<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StaffNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::create([
            'name' => 'Staff Notif '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-notif-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    public function test_endpoint_counts_pending_verifications_and_today_checkins(): void
    {
        // 1 pembayaran menunggu verifikasi.
        $visitorA = Visitor::create(['name' => 'Tamu A', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        $reservationA = Reservation::create([
            'order_code' => 'SIRES-NTF-A',
            'visitor_id' => $visitorA->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 150000,
            'status' => 'waiting_verification',
        ]);
        Payment::create(['reservation_id' => $reservationA->id, 'method' => 'manual_transfer', 'status' => 'pending', 'proof_image' => 'reservations/proofs/x/y.png']);

        // 1 kedatangan hari ini (paid).
        $visitorB = Visitor::create(['name' => 'Tamu B', 'whatsapp_number' => '0813'.random_int(1000000, 9999999)]);
        Reservation::create([
            'order_code' => 'SIRES-NTF-B',
            'visitor_id' => $visitorB->id,
            'check_in_date' => now('Asia/Jakarta')->toDateString(),
            'check_in_time' => '14:00:00',
            'check_out_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'total_price' => 350000,
            'status' => 'paid',
        ]);

        $this->actingAs($this->staff(User::ROLE_KASIR));
        $response = $this->getJson('/staff-notifications');

        $response->assertOk()
            ->assertJsonPath('pending_verifications', 1)
            ->assertJsonPath('today_checkins', 1)
            ->assertJsonPath('can_verify', true);

        $items = $response->json('items');
        $this->assertCount(2, $items);
        $this->assertSame('verification', $items[0]['type']);
        $this->assertSame('checkin', $items[1]['type']);
    }

    public function test_kasir_makanan_sees_counts_without_verify_permission(): void
    {
        $this->actingAs($this->staff(User::ROLE_KASIR_MAKANAN));

        $this->getJson('/staff-notifications')->assertOk()->assertJsonPath('can_verify', false);
    }

    public function test_staff_badge_is_server_rendered_and_updates_after_verify(): void
    {
        $visitor = Visitor::create(['name' => 'Tamu Badge', 'whatsapp_number' => '0814'.random_int(1000000, 9999999)]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-BDG',
            'visitor_id' => $visitor->id,
            // Besok versi WIB (bukan now() UTC — near midnight WIBUTC date-nya
            // bisa sama dengan "hari ini WIB" dan masuk hitungan checkin).
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 150000,
            'status' => 'waiting_verification',
        ]);
        Payment::create(['reservation_id' => $reservation->id, 'method' => 'manual_transfer', 'status' => 'pending', 'proof_image' => 'reservations/proofs/badge/x.png']);

        $this->actingAs($this->staff(User::ROLE_KASIR));

        // Page load pertama: badge server-rendered dengan hitungan 1.
        $response = $this->get('/pengeluaran');
        $response->assertOk()->assertSee('id="notif-badge"', false)->assertSee('ring-green-900 ">1</span>', false);

        // Verifikasi (jalur service kasir) → reload halaman mana pun:
        // badge server-rendered langsung 0 — tanpa menunggu polling JS.
        app(PaymentService::class)->verify($reservation->id, true, request(), 'kasir_web');

        $after = $this->get('/pengeluaran');
        $after->assertOk()->assertSee('ring-green-900 hidden">0</span>', false);
    }

    public function test_notifications_never_leak_guest_personal_data(): void
    {
        // PRIVASI owner: notifikasi staf tidak memuat nama/HP tamu —
        // hanya kode order + nominal/waktu (detail di halaman internal).
        $visitorA = Visitor::create(['name' => 'RAHASIA-NAMA-TAMU', 'whatsapp_number' => '081299998888']);
        Reservation::create([
            'order_code' => 'SIRES-PRV-A',
            'visitor_id' => $visitorA->id,
            'check_in_date' => now('Asia/Jakarta')->toDateString(),
            'check_in_time' => '10:00:00',
            'check_out_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'total_price' => 100000,
            'status' => 'paid',
        ]);

        $visitorB = Visitor::create(['name' => 'RAHASIA-KEDUA', 'whatsapp_number' => '081277776666']);
        $reservationB = Reservation::create([
            'order_code' => 'SIRES-PRV-B',
            'visitor_id' => $visitorB->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 50000,
            'status' => 'waiting_verification',
        ]);
        Payment::create(['reservation_id' => $reservationB->id, 'method' => 'manual_transfer', 'status' => 'pending', 'proof_image' => 'reservations/proofs/prv/x.png']);

        $this->actingAs($this->staff(User::ROLE_KASIR));
        $response = $this->getJson('/staff-notifications');
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('RAHASIA-NAMA-TAMU', $content);
        $this->assertStringNotContainsString('RAHASIA-KEDUA', $content);
        $this->assertStringNotContainsString('081299998888', $content);
        $this->assertStringNotContainsString('081277776666', $content);
    }

    public function test_checkin_and_guest_rejected(): void
    {
        $this->actingAs($this->staff(User::ROLE_CHECKIN));
        $this->getJson('/staff-notifications')->assertForbidden(); // role middleware → 403 utk JSON

        Auth::guard()->forgetUser();
        $this->getJson('/staff-notifications')->assertUnauthorized(); // guest → 401 utk JSON
    }
}
