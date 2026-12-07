<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Visitor;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReservationStatusNotifyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.fonnte.token' => 'test-fonnte-token']);
    }

    private function makeReservation(string $status): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Notif',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        return Reservation::create([
            'order_code' => 'SIRES-NOTIF-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 80000,
            'status' => $status,
        ]);
    }

    public function test_rejected_payment_notifies_guest_via_whatsapp(): void
    {
        $reservation = $this->makeReservation('waiting_verification');
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'manual_transfer',
            'status' => 'pending',
        ]);

        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $this->assertTrue(app(PaymentService::class)->reject($reservation->fresh()));

        Http::assertSent(fn ($request) => str_contains($request['message'], 'PEMBAYARAN DITOLAK')
            && str_contains($request['message'], $reservation->order_code));

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_expired_unpaid_reservation_notifies_guest(): void
    {
        $reservation = $this->makeReservation('pending');
        DB::table('reservations')->where('id', $reservation->id)->update(['created_at' => now()->subHours(2)]);

        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['message'], 'PESANAN KEDALUWARSA')
            && str_contains($request['message'], 'belum dibayar')
            && str_contains($request['message'], $reservation->order_code));

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_expired_unverified_reservation_notifies_guest(): void
    {
        $reservation = $this->makeReservation('waiting_verification');
        DB::table('reservations')->where('id', $reservation->id)->update(['updated_at' => now()->subHours(25)]);

        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['message'], 'VERIFIKASI KEDALUWARSA')
            && str_contains($request['message'], $reservation->order_code));

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_whatsapp_failure_does_not_break_rejection_flow(): void
    {
        $reservation = $this->makeReservation('waiting_verification');
        DB::table('reservations')->where('id', $reservation->id)->update(['updated_at' => now()->subHours(25)]);

        Http::fake(['*' => Http::response(['status' => false], 500)]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_missing_whatsapp_number_does_not_break_flow(): void
    {
        $visitor = Visitor::create(['name' => 'Tanpa WA', 'whatsapp_number' => null]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-NOWA',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 80000,
            'status' => 'waiting_verification',
        ]);
        DB::table('reservations')->where('id', $reservation->id)->update(['updated_at' => now()->subHours(25)]);

        Http::fake();

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame('cancelled', $reservation->fresh()->status);
    }
}
