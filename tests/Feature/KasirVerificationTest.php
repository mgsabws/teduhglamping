<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KasirVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Notifikasi Telegram/Wa tidak benar-benar dikirim saat test.
        Http::fake();
    }

    private function staff(string $role): User
    {
        return User::create([
            'name' => 'Staff Verif '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-verif-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    private function pendingReservation(string $status = 'waiting_verification'): Reservation
    {
        $visitor = Visitor::create(['name' => 'Tamu Verif '.uniqid(), 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-VRF-'.strtoupper(bin2hex(random_bytes(3))),
            'visitor_id' => $visitor->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 150000,
            'status' => $status,
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'pending',
            'proof_image' => 'reservations/proofs/test/bukti.png',
        ]);

        return $reservation;
    }

    public function test_kasir_sees_queue_and_verifies_payment(): void
    {
        $kasir = $this->staff(User::ROLE_KASIR);
        $reservation = $this->pendingReservation();

        $this->actingAs($kasir);

        $this->get('/verifikasi')->assertOk()->assertSee($reservation->order_code);

        $this->put('/verifikasi/'.$reservation->id.'/verify')->assertRedirect();

        $this->assertSame('verified', $reservation->fresh()->payment->status);
        $this->assertSame('paid', $reservation->fresh()->status);

        $log = ActivityLog::where('event', 'payment.verified')->latest('id')->firstOrFail();
        $this->assertSame($kasir->id, $log->user_id);
        $this->assertSame('kasir_web', $log->properties['channel']);

        // Notifikasi kasir HARUS hilang segera setelah diverifikasi —
        // hitungan endpoint langsung nol (badge navbar ikut nol di poll
        // berikutnya / refresh tab).
        $this->getJson('/staff-notifications')
            ->assertOk()
            ->assertJsonPath('pending_verifications', 0);
    }

    public function test_kasir_rejects_with_reason_and_reservation_cancelled(): void
    {
        $kasir = $this->staff(User::ROLE_KASIR);
        $reservation = $this->pendingReservation();

        $this->actingAs($kasir);

        // Tanpa alasan → ditolak validasi.
        $this->put('/verifikasi/'.$reservation->id.'/reject')->assertSessionHasErrors('reason');
        $this->assertSame('waiting_verification', $reservation->fresh()->status);

        $this->put('/verifikasi/'.$reservation->id.'/reject', ['reason' => 'Bukti tidak sesuai nominal'])
            ->assertRedirect();

        $this->assertSame('cancelled', $reservation->fresh()->status);
        $this->assertSame('rejected', $reservation->fresh()->payment->status);

        $log = ActivityLog::where('event', 'payment.rejected')->latest('id')->firstOrFail();
        $this->assertSame('Bukti tidak sesuai nominal', $log->properties['reason']);
        $this->assertSame('kasir_web', $log->properties['channel']);

        // Notifikasi juga hilang setelah ditolak.
        $this->getJson('/staff-notifications')->assertOk()->assertJsonPath('pending_verifications', 0);
    }

    public function test_non_kasir_roles_rejected(): void
    {
        foreach ([User::ROLE_KASIR_MAKANAN, User::ROLE_CHECKIN] as $role) {
            $this->actingAs($this->staff($role));
            $this->get('/verifikasi')->assertRedirect();
        }

        // Guest tanpa login juga ditolak.
        Auth::guard()->forgetUser();
        $this->get('/verifikasi')->assertRedirect();
    }
}
