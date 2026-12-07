<?php

namespace Tests\Feature;

use App\Models\ChatbotMessage;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use App\Services\ChatbotMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImprovementFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    public function test_expire_pending_skips_active_midtrans_gateway_reservations(): void
    {
        $visitor = Visitor::create(['name' => 'Midtrans Guest', 'whatsapp_number' => '6281234567890']);
        $unit = Unit::create(['name' => 'Tenda MT', 'type' => 'glamping', 'price' => 250000, 'capacity' => 2, 'stock' => 2]);

        $activeMidtrans = Reservation::create([
            'order_code' => 'SIRES-MTACTIVE',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-04-01',
            'check_out_date' => '2027-04-02',
            'total_price' => 250000,
            'status' => 'pending',
        ]);
        $activeMidtrans->forceFill(['created_at' => now()->subHours(2)])->save();

        Payment::create([
            'reservation_id' => $activeMidtrans->id,
            'method' => 'gateway',
            'provider' => 'midtrans',
            'provider_order_id' => 'SIRES-MTACTIVE-101010',
            'proof_image' => null,
            'status' => 'pending',
            'expires_at' => now()->addHours(20),
        ]);

        $plainPending = Reservation::create([
            'order_code' => 'SIRES-EXPIRED1',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-04-05',
            'check_out_date' => '2027-04-06',
            'total_price' => 250000,
            'status' => 'pending',
        ]);
        $plainPending->forceFill(['created_at' => now()->subHours(2)])->save();

        $this->artisan('reservations:expire-pending', ['--hours' => 1])->assertSuccessful();

        $this->assertSame('pending', $activeMidtrans->fresh()->status);
        $this->assertSame('cancelled', $plainPending->fresh()->status);
    }

    public function test_admin_reservation_verify_updates_payment_ticket_and_audit_log(): void
    {
        $admin = $this->makeUser('admin');
        $this->enableTwoFactor($admin); // enforcement: verify lewat panel admin web
        $visitor = Visitor::create(['name' => 'Verify Guest', 'whatsapp_number' => '6281234567891']);
        $unit = Unit::create(['name' => 'Tenda Verif', 'type' => 'glamping', 'price' => 250000, 'capacity' => 2, 'stock' => 2]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-ADMVER1',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-05-01',
            'check_out_date' => '2027-05-02',
            'total_price' => 250000,
            'status' => 'waiting_verification',
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'proof_image' => 'reservations/proofs/test.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.reservations.verify', $reservation))
            ->assertRedirect();

        $this->assertSame('paid', $reservation->fresh()->status);
        $this->assertSame('verified', $reservation->payment->fresh()->status);
        $this->assertNotNull(Ticket::where('reservation_id', $reservation->id)->first());
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'payment.verified',
            'subject_label' => 'SIRES-ADMVER1',
        ]);
    }

    public function test_guest_status_hides_pii_and_storage_fallback_works_alongside_signed_private_proofs(): void
    {
        Storage::disk('public')->put('test-public-image.txt', 'public-ok');
        Storage::disk('local')->put('reservations/proofs/test-proof.txt', 'private-ok');

        $visitor = Visitor::create([
            'name' => 'Tamu Rahasia',
            'whatsapp_number' => '628999000111',
            'email' => 'rahasia@example.com',
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-PRIV01',
            'visitor_id' => $visitor->id,
            'check_in_date' => '2027-05-10',
            'check_out_date' => '2027-05-11',
            'total_price' => 50000,
            'status' => 'waiting_verification',
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'proof_image' => 'reservations/proofs/test-proof.txt',
            'gateway_payload' => ['secret_gateway_field' => 'must-not-leak'],
            'status' => 'pending',
        ]);

        $res = $this->withoutMiddleware()->postJson('/status', ['order_code' => 'SIRES-PRIV01']);
        $res->assertOk()
            ->assertJsonPath('reservation.visitor.name', 'Tamu Rahasia')
            ->assertJsonMissingPath('reservation.visitor.whatsapp_number')
            ->assertJsonMissingPath('reservation.visitor.email')
            ->assertJsonMissingPath('payment.gateway_payload');

        $proofUrl = (string) $res->json('proof_url');
        $this->assertStringStartsWith('/private-storage/', $proofUrl);

        $this->get($proofUrl)->assertOk();
        $this->get('/storage/test-public-image.txt')->assertOk();

        Storage::disk('public')->delete('test-public-image.txt');
        Storage::disk('local')->delete('reservations/proofs/test-proof.txt');
    }

    public function test_sanctum_bearer_token_can_access_role_protected_api_endpoints(): void
    {
        $kasir = $this->makeUser('kasir');
        Product::create([
            'name' => 'Kopi Sanctum',
            'category' => 'minuman',
            'price' => 15000,
            'type' => 'pos',
            'stock' => 10,
        ]);

        $token = $kasir->createToken('mobile-pos')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/pos/products')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Kopi Sanctum');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/units')
            ->assertStatus(403);
    }

    public function test_pos_notifications_enforce_role_and_scope_on_done_and_taken(): void
    {
        $checkin = $this->makeUser('checkin');
        $kasirMakanan = $this->makeUser('kasir_makanan');
        $visitor = Visitor::create(['name' => 'Notif Scope', 'whatsapp_number' => '628111222333']);
        $unit = Unit::create(['name' => 'Tenda Scope', 'type' => 'glamping', 'price' => 250000, 'capacity' => 2, 'stock' => 1]);

        $unitReservation = Reservation::create([
            'order_code' => 'SIRES-UNITONLY',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-06-01',
            'check_out_date' => '2027-06-02',
            'total_price' => 250000,
            'status' => 'paid',
        ]);

        $this->actingAs($checkin)->getJson('/api/pos/notifications')->assertStatus(403);
        $this->actingAs($checkin)->postJson('/api/pos/notifications/'.$unitReservation->id.'/done')->assertStatus(403);
        $this->actingAs($kasirMakanan)->postJson('/api/pos/notifications/'.$unitReservation->id.'/done')->assertStatus(403);

        $food = Product::create(['name' => 'Nasi Goreng', 'category' => 'makanan', 'price' => 15000, 'type' => 'pos', 'stock' => 10, 'for_kasir_makanan' => true]);
        $foodReservation = Reservation::create([
            'order_code' => 'SIRES-FOOD1',
            'visitor_id' => $visitor->id,
            'check_in_date' => '2027-06-01',
            'check_out_date' => '2027-06-02',
            'total_price' => 15000,
            'status' => 'paid',
        ]);
        ReservationAddon::create([
            'reservation_id' => $foodReservation->id,
            'product_id' => $food->id,
            'quantity' => 1,
            'price' => 15000,
        ]);

        $this->actingAs($kasirMakanan)->postJson('/api/pos/notifications/'.$foodReservation->id.'/done')->assertOk();
    }

    public function test_get_logout_is_not_allowed(): void
    {
        $user = $this->makeUser('admin');
        $this->actingAs($user)->get('/logout')->assertStatus(405);
    }

    public function test_chatbot_examples_exclude_pii_and_order_codes(): void
    {
        ChatbotMessage::create(['session_id' => 's1', 'role' => 'user', 'content' => 'Cek pesanan SIRES-ABC12345 atas nama 081234567890']);
        ChatbotMessage::create(['session_id' => 's1', 'role' => 'bot', 'content' => 'Pesanan SIRES-ABC12345 lunas']);
        ChatbotMessage::create(['session_id' => 's2', 'role' => 'user', 'content' => 'Apakah ada mushola di area glamping?']);
        ChatbotMessage::create(['session_id' => 's2', 'role' => 'bot', 'content' => 'Ya, tersedia musala yang nyaman di area wisata.']);

        $service = app(ChatbotMessageService::class);
        $examples = $service->relevantExamples('pesanan SIRES-ABC12345 atau mushola glamping');

        $this->assertStringNotContainsString('SIRES-ABC12345', $examples);
        $this->assertStringNotContainsString('081234567890', $examples);
        $this->assertStringContainsString('musala', $examples);
    }

    public function test_dashboard_analytics_counts_only_paid_or_confirmed_online_revenue(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 12:00:00', 'Asia/Jakarta'));

        $admin = $this->makeUser('admin');
        $visitor = Visitor::create(['name' => 'Dash Tamu', 'whatsapp_number' => '628123000111']);

        Reservation::create([
            'order_code' => 'SIRES-DASHPAID',
            'visitor_id' => $visitor->id,
            'check_in_date' => '2026-11-28',
            'check_out_date' => '2026-11-29',
            'total_price' => 200000,
            'status' => 'paid',
        ]);

        Reservation::create([
            'order_code' => 'SIRES-DASHPEND',
            'visitor_id' => $visitor->id,
            'check_in_date' => '2026-11-28',
            'check_out_date' => '2026-11-29',
            'total_price' => 500000,
            'status' => 'pending',
        ]);

        $res = $this->actingAs($admin)->getJson('/api/admin/dashboard-analytics?days=7');
        $res->assertOk()
            ->assertJsonPath('totals.visitors', 2)
            ->assertJsonPath('totals.sales', 1)
            ->assertJsonPath('totals.online_revenue', 200000);

        Carbon::setTestNow();
    }

    public function test_product_csv_export_neutralizes_formula_injection(): void
    {
        $admin = $this->makeUser('admin');
        Product::create([
            'name' => '=CMD("calc")',
            'category' => 'makanan',
            'price' => 10000,
            'type' => 'pos',
            'stock' => 5,
        ]);

        $response = $this->actingAs($admin)->get('/api/admin/products/export');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=CMD", $csv);
    }
}
