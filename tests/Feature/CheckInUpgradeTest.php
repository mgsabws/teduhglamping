<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\PosTransactionDetail;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(): User
    {
        return User::create([
            'name' => 'Petugas Checkin',
            'email' => 'checkin-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_CHECKIN,
        ]);
    }

    private function reservation(string $status, ?string $checkInDate = null): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu CI '.uniqid(),
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-CI-'.strtoupper(bin2hex(random_bytes(3))),
            'visitor_id' => $visitor->id,
            'check_in_date' => $checkInDate ?? now('Asia/Jakarta')->toDateString(),
            'check_in_time' => '10:00:00',
            'check_out_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_time' => '12:00:00',
            'total_price' => 100000,
            'status' => $status,
        ]);

        Ticket::create([
            'reservation_id' => $reservation->id,
            'unique_hash_sha256' => bin2hex(random_bytes(32)),
        ]);

        return $reservation;
    }

    // ── Validasi via order code ──────────────────────────────────────

    public function test_checkin_via_order_code_marks_ticket_used_and_confirms(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid');

        $response = $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertTrue((bool) $reservation->fresh()->ticket->is_used);
        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    public function test_checkin_via_hash_still_works(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid');

        $this->postJson('/api/checkin/validate', ['hash' => $reservation->ticket->unique_hash_sha256])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_unknown_order_code_returns_404(): void
    {
        $this->actingAs($this->petugas());

        $this->postJson('/api/checkin/validate', ['order_code' => 'SIRES-TIDAKADA'])->assertNotFound();
    }

    public function test_reservation_without_ticket_gets_helpful_message(): void
    {
        $this->actingAs($this->petugas());
        $visitor = Visitor::create(['name' => 'Tamu Tanpa Tiket', 'whatsapp_number' => '081200000088']);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-TANPATIKET',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'total_price' => 50000,
            'status' => 'paid',
        ]);

        $this->postJson('/api/checkin/validate', ['order_code' => 'SIRES-TANPATIKET'])
            ->assertNotFound()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'belum memiliki e-ticket'));

        $this->assertNotNull($reservation);
    }

    // ── Guard tanggal pemesanan (scan wajib di hari H) ────────────────

    public function test_checkin_before_booking_date_is_rejected(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid', now('Asia/Jakarta')->addDay()->toDateString());

        $response = $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code]);

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('status', 'invalid_date');
        $this->assertStringContainsString('tanggal pemesanan', (string) $response->json('message'));

        $this->assertFalse((bool) $reservation->fresh()->ticket->is_used);
        $this->assertSame('paid', $reservation->fresh()->status);
        $this->assertNotNull(ActivityLog::where('event', 'checkin.rejected')->first());
    }

    public function test_checkin_after_booking_date_is_rejected(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid', now('Asia/Jakarta')->subDay()->toDateString());

        $response = $this->postJson('/api/checkin/validate', ['hash' => $reservation->ticket->unique_hash_sha256]);

        $response->assertStatus(409)
            ->assertJsonPath('status', 'invalid_date');
        $this->assertFalse((bool) $reservation->fresh()->ticket->is_used);
    }

    // ── Guard status reservasi (batal / belum lunas) ─────────────────

    public function test_cancelled_reservation_ticket_is_rejected_at_checkin(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('cancelled');

        $response = $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code]);

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('status', 'invalid');
        $this->assertStringContainsString('DIBATALKAN', (string) $response->json('message'));

        // Tiket TIDAK terpakai & reservasi tetap cancelled.
        $this->assertFalse((bool) $reservation->fresh()->ticket->is_used);
        $this->assertNull($reservation->fresh()->ticket->used_at);
        $this->assertSame('cancelled', $reservation->fresh()->status);

        // Jejak audit percobaan check-in ditolak.
        $this->assertNotNull(ActivityLog::where('event', 'checkin.rejected')->first());
    }

    public function test_unpaid_reservation_ticket_is_rejected_at_checkin(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('pending');

        $response = $this->postJson('/api/checkin/validate', ['hash' => $reservation->ticket->unique_hash_sha256]);

        $response->assertStatus(409)
            ->assertJsonPath('success', false);
        $this->assertStringContainsString('belum lunas', (string) $response->json('message'));
        $this->assertFalse((bool) $reservation->fresh()->ticket->is_used);
    }

    public function test_used_ticket_via_order_code_returns_409(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid');
        $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code])->assertOk();

        // Scan kedua → 409 used.
        $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code])->assertStatus(409);
    }

    // ── Undo check-in ────────────────────────────────────────────────

    public function test_undo_restores_ticket_and_status_with_audit(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid');

        $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code])->assertOk();
        $this->assertTrue((bool) $reservation->fresh()->ticket->is_used);

        $response = $this->postJson('/api/checkin/undo', ['order_code' => $reservation->order_code]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertFalse((bool) $reservation->fresh()->ticket->is_used);
        $this->assertNull($reservation->fresh()->ticket->used_at);
        $this->assertSame('paid', $reservation->fresh()->status);
        $this->assertNotNull(ActivityLog::where('event', 'checkin.undone')->first());

        // Bisa discan ulang setelah undo.
        $this->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code])->assertOk();
    }

    public function test_undo_when_not_checked_in_returns_422(): void
    {
        $this->actingAs($this->petugas());
        $reservation = $this->reservation('paid');

        $this->postJson('/api/checkin/undo', ['order_code' => $reservation->order_code])->assertStatus(422);
    }

    public function test_undo_unknown_code_returns_404(): void
    {
        $this->actingAs($this->petugas());

        $this->postJson('/api/checkin/undo', ['order_code' => 'SIRES-KOSONG'])->assertNotFound();
    }

    // ── Pesanan online & antrean check-in ────────────────────────────

    public function test_orders_endpoint_groups_arrivals_by_queue(): void
    {
        $this->actingAs($this->petugas());

        $verif = $this->reservation('waiting_verification');
        $siap = $this->reservation('paid');
        $this->reservation('paid', now('Asia/Jakarta')->addDay()->toDateString()); // mendatang — ikut antrean
        $this->reservation('cancelled'); // excluded

        $response = $this->getJson('/api/checkin/orders');

        $response->assertOk();
        $this->assertSame(3, $response->json('summary.total'));
        $this->assertSame(1, $response->json('summary.menunggu_verifikasi'));
        $this->assertSame(2, $response->json('summary.siap_checkin'));
        $this->assertSame(0, $response->json('summary.sudah_masuk'));

        // Scan satu yang siap → pindah grup ke sudah_masuk.
        $this->postJson('/api/checkin/validate', ['order_code' => $siap->order_code])->assertOk();

        $after = $this->getJson('/api/checkin/orders')->json('summary');
        $this->assertSame(1, $after['siap_checkin']);
        $this->assertSame(1, $after['sudah_masuk']);

        $groups = collect($this->getJson('/api/checkin/orders')->json('groups.siap_checkin'))->keyBy('order_code');
        $this->assertArrayNotHasKey($siap->order_code, $groups);
    }

    public function test_orders_endpoint_rejects_kasir(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Orders',
            'email' => 'kasir-orders-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));

        $this->getJson('/api/checkin/orders')->assertForbidden();
    }

    // ── Statistik gerbang (display kiosk — pesanan/antrean, bukan revenue) ──

    public function test_stats_include_tickets_sold_and_orders_without_revenue(): void
    {
        $this->actingAs($this->petugas());

        $tiket = Product::create(['name' => 'Tiket '.uniqid(), 'category' => 'tiket_masuk', 'price' => 15000, 'type' => 'addon', 'stock' => 100]);
        $kasir = User::create([
            'name' => 'Kasir Stats',
            'email' => 'kasir-stats-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
        $pos = PosTransaction::create(['user_id' => $kasir->id, 'total_amount' => 30000, 'payment_method' => 'cash']);
        PosTransactionDetail::create(['pos_transaction_id' => $pos->id, 'product_id' => $tiket->id, 'quantity' => 2, 'subtotal' => 30000]);

        $reservation = $this->reservation('paid');
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'verified',
            'verified_at' => now(),
        ]);

        $response = $this->getJson('/api/checkin/stats');

        $response->assertOk();
        $this->assertSame(2, $response->json('tickets_sold_today'));
        // Kedatangan online hari ini + antrean belum scan — PENGHANTIAN
        // revenue dihapus dari tampilan gerbang (keuangan wilayah admin/kasir).
        $this->assertSame(1, $response->json('orders_today'));
        $this->assertSame(1, $response->json('pending_checkin'));
        $this->assertArrayNotHasKey('revenue_today', $response->json());

        // Kasir (pemegang display kiosk) boleh membaca stats.
        $this->actingAs($kasir);
        $this->getJson('/api/checkin/stats')->assertOk();
    }

    // ── Halaman per role (check-in: scanner/tiket/pesanan; display: kasir) ──

    public function test_checkin_pages_render_for_officer(): void
    {
        $this->actingAs($this->petugas());

        $this->get('/checkin')->assertOk();
        $this->get('/checkin/tiket')->assertOk();
        $this->get('/checkin/pesanan')->assertOk()->assertSee('Pesanan Online & Antrean');

        // Riwayat check-in dihapus dari role ini (laporan = wilayah admin/kasir).
        $this->get('/riwayat-checkin')->assertNotFound();
        // Display kiosk pindah ke kasir.
        $this->get('/checkin/display')->assertRedirect();
    }

    public function test_display_kiosk_and_order_access_per_role(): void
    {
        $kasir = User::create([
            'name' => 'Kasir CI',
            'email' => 'kasir-ci-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);

        // Kasir: display kiosk YA, halaman pesanan check-in TIDAK.
        $this->actingAs($kasir);
        $this->get('/checkin/display')->assertOk()->assertSee('CHECK-IN HARI INI');
        $this->get('/checkin/pesanan')->assertRedirect();
        $this->get('/checkin')->assertRedirect();
    }
}
