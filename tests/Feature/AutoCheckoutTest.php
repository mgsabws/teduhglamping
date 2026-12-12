<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutoCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(string $status, string $checkOutDate, bool $ticketUsed = false): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Checkout',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        $reservation = Reservation::create([
            'order_code' => 'SIRES-CO-'.uniqid(),
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => $checkOutDate,
            'check_out_time' => '12:00:00',
            'total_price' => 100000,
            'status' => $status,
        ]);

        if ($ticketUsed || $status === 'confirmed') {
            Ticket::create([
                'reservation_id' => $reservation->id,
                'unique_hash_sha256' => bin2hex(random_bytes(32)),
                'is_used' => $ticketUsed,
                'used_at' => $ticketUsed ? now()->subDay() : null,
            ]);
        }

        return $reservation;
    }

    public function test_checked_in_reservation_past_checkout_is_marked_checked_out(): void
    {
        $reservation = $this->makeReservation('confirmed', now()->subDay()->toDateString(), true);

        $this->artisan('reservations:auto-checkout')->assertSuccessful();

        $this->assertSame('checked_out', $reservation->fresh()->status);
        $this->assertNotNull(ActivityLog::where('event', 'reservation.auto_checked_out')->first());
    }

    public function test_no_show_without_ticket_scan_is_left_untouched(): void
    {
        // Paid/confirmed TANPA scan gate = no-show — keputusan admin, bukan auto check-out.
        $noShow = $this->makeReservation('confirmed', now()->subDay()->toDateString(), false);

        $this->artisan('reservations:auto-checkout')->assertSuccessful();

        $this->assertSame('confirmed', $noShow->fresh()->status);
    }

    public function test_future_checkout_is_not_touched(): void
    {
        $active = $this->makeReservation('confirmed', now()->addDay()->toDateString(), true);

        $this->artisan('reservations:auto-checkout')->assertSuccessful();

        $this->assertSame('confirmed', $active->fresh()->status);
    }

    public function test_pending_reservation_is_not_touched(): void
    {
        $pending = $this->makeReservation('pending', now()->subDay()->toDateString(), false);

        $this->artisan('reservations:auto-checkout')->assertSuccessful();

        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_auto_checkout_sends_review_invite_via_whatsapp(): void
    {
        $reservation = $this->makeReservation('confirmed', now()->subDay()->toDateString(), true);

        // Set Fonnte token agar service tidak throw sebelum HTTP call
        config(['services.fonnte.token' => 'test-token']);

        // Fake Fonnte WhatsApp API call
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $this->artisan('reservations:auto-checkout')->assertSuccessful();

        $this->assertSame('checked_out', $reservation->fresh()->status);
        Http::assertSent(fn ($request) => str_contains($request['message'], 'TERIMA KASIH SUDAH BERKUNJUNG')
            && str_contains($request['message'], $reservation->order_code)
            && str_contains($request['message'], 'ulasan bintang'));
    }

    public function test_review_invite_failure_does_not_block_auto_checkout(): void
    {
        $reservation = $this->makeReservation('confirmed', now()->subDay()->toDateString(), true);

        Http::fake(['*' => Http::response(['status' => false], 500)]);

        $this->artisan('reservations:auto-checkout')->assertSuccessful();

        $this->assertSame('checked_out', $reservation->fresh()->status);
    }

    public function test_run_is_idempotent_and_silent_when_nothing_due(): void
    {
        $this->artisan('reservations:auto-checkout')->assertSuccessful();
        $this->assertNull(ActivityLog::where('event', 'reservation.auto_checked_out')->first());
    }
}
