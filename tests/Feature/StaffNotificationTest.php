<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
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

    public function test_checkin_and_guest_rejected(): void
    {
        $this->actingAs($this->staff(User::ROLE_CHECKIN));
        $this->getJson('/staff-notifications')->assertForbidden(); // role middleware → 403 utk JSON

        Auth::guard()->forgetUser();
        $this->getJson('/staff-notifications')->assertUnauthorized(); // guest → 401 utk JSON
    }
}
