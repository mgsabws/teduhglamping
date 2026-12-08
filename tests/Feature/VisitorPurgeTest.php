<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VisitorPurgeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function visitor(string $name = 'Tamu PII'): Visitor
    {
        return Visitor::create(['name' => $name, 'whatsapp_number' => '0812'.random_int(1000000, 9999999), 'email' => 'pii@example.com']);
    }

    private function reservation(Visitor $visitor, string $status, array $extra = []): Reservation
    {
        return Reservation::create(array_merge([
            'order_code' => 'SIRES-PII-'.strtoupper(bin2hex(random_bytes(3))),
            'visitor_id' => $visitor->id,
            'check_in_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'total_price' => 100000,
            'status' => $status,
        ], $extra));
    }

    public function test_pending_without_proof_is_purged_after_limit(): void
    {
        Carbon::setTestNow(Carbon::now('Asia/Jakarta')->subMinutes(6));
        $visitor = $this->visitor();
        $reservation = $this->reservation($visitor, 'pending', ['ktp_number' => '3201', 'ktp_name' => 'PII KTP']);
        Carbon::setTestNow();

        $this->artisan('visitors:purge-unverified')->assertSuccessful();

        $visitor->refresh();
        $this->assertSame('Tamu (data dihapus)', $visitor->name);
        $this->assertSame('', $visitor->whatsapp_number);
        $this->assertNull($visitor->email);

        $reservation->refresh();
        $this->assertNull($reservation->ktp_number);
        $this->assertNull($reservation->ktp_name);
        $this->assertSame('pending', $reservation->status); // catatan order tetap (anonim)

        $this->assertSame(1, ActivityLog::where('event', 'visitor.purged_unverified')->count());
    }

    public function test_young_pending_without_proof_is_kept(): void
    {
        $visitor = $this->visitor('Tamu Muda');
        $this->reservation($visitor, 'pending');

        $this->artisan('visitors:purge-unverified')->assertSuccessful();

        $this->assertSame('Tamu Muda', $visitor->fresh()->name);
        $this->assertSame(0, ActivityLog::where('event', 'visitor.purged_unverified')->count());
    }

    public function test_pending_with_proof_is_kept(): void
    {
        Carbon::setTestNow(Carbon::now('Asia/Jakarta')->subMinutes(6));
        $visitor = $this->visitor('Tamu Bukti');
        $reservation = $this->reservation($visitor, 'waiting_verification');
        Payment::create(['reservation_id' => $reservation->id, 'method' => 'manual_transfer', 'status' => 'pending', 'proof_image' => 'reservations/proofs/pii/x.png']);
        Carbon::setTestNow();

        $this->artisan('visitors:purge-unverified')->assertSuccessful();

        $this->assertSame('Tamu Bukti', $visitor->fresh()->name);
    }

    public function test_verified_and_waiting_verification_never_purged(): void
    {
        Carbon::setTestNow(Carbon::now('Asia/Jakarta')->subMinutes(6));
        $vPaid = $this->visitor('Tamu Verified');
        $rPaid = $this->reservation($vPaid, 'paid');
        Payment::create(['reservation_id' => $rPaid->id, 'method' => 'manual_transfer', 'status' => 'verified', 'proof_image' => 'a/b.png', 'verified_at' => now()]);

        $vWait = $this->visitor('Tamu Waiting');
        $this->reservation($vWait, 'waiting_verification');

        Carbon::setTestNow();
        $this->artisan('visitors:purge-unverified')->assertSuccessful();

        $this->assertSame('Tamu Verified', $vPaid->fresh()->name);
        $this->assertSame('Tamu Waiting', $vWait->fresh()->name);
    }

    public function test_shared_visitor_with_one_live_reservation_is_kept(): void
    {
        Carbon::setTestNow(Carbon::now('Asia/Jakarta')->subMinutes(6));
        $visitor = $this->visitor('Tamu Shared');
        $this->reservation($visitor, 'pending'); // lama, tanpa bukti → purgeable
        $this->reservation($visitor, 'paid');   // masih hidup → tamu utuh
        Carbon::setTestNow();

        $this->artisan('visitors:purge-unverified')->assertSuccessful();

        $this->assertSame('Tamu Shared', $visitor->fresh()->name);
    }
}
