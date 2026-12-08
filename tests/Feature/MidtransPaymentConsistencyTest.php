<?php

namespace Tests\Feature;

use App\Jobs\SendETicketJob;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\Unit;
use App\Models\Visitor;
use App\Services\MidtransService;
use App\Services\ReservationCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class MidtransPaymentConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private function createReservation(array $reservationAttributes = []): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Payment Consistency Test',
            'whatsapp_number' => '081700000099',
            'email' => 'payment-consistency@example.com',
        ]);

        $unit = Unit::create([
            'name' => 'Tenda Konsistensi',
            'type' => 'glamping',
            'price' => 300000,
            'capacity' => 2,
            'stock' => 1,
        ]);

        return Reservation::create(array_merge([
            'order_code' => 'SIRES-CONSISTENCY',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-03-01',
            'check_out_date' => '2027-03-02',
            'total_price' => 315000,
            'status' => 'pending',
        ], $reservationAttributes));
    }

    public function test_active_midtrans_payment_is_not_cancelled_after_one_hour(): void
    {
        $this->freezeTime(function (): void {
            $reservation = $this->createReservation([
                'created_at' => null,
            ]);
            $reservation->forceFill(['created_at' => now()->subHours(2)])->save();

            Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'gateway',
                'provider' => 'midtrans',
                'provider_order_id' => $reservation->order_code.'-120000',
                'proof_image' => 'gateway',
                'status' => 'pending',
                'expires_at' => now()->addHours(22),
            ]);

            $this->artisan('reservations:expire-pending')
                ->assertExitCode(0);

            $this->assertSame('pending', $reservation->fresh()->status);
            $this->assertSame('pending', $reservation->payment->fresh()->status);
        });
    }

    public function test_expired_midtrans_payment_reservation_is_cancelled(): void
    {
        $this->freezeTime(function (): void {
            $reservation = $this->createReservation([
                'created_at' => null,
            ]);
            $reservation->forceFill(['created_at' => now()->subHours(25)])->save();

            Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'gateway',
                'provider' => 'midtrans',
                'provider_order_id' => $reservation->order_code.'-120000',
                'proof_image' => 'gateway',
                'status' => 'pending',
                'expires_at' => now()->subMinute(),
            ]);

            $this->artisan('reservations:expire-pending')
                ->assertExitCode(0);

            $this->assertSame('cancelled', $reservation->fresh()->status);
            $this->assertSame('rejected', $reservation->payment->fresh()->status);
        });
    }

    public function test_waiting_verification_reservation_is_cancelled_after_threshold(): void
    {
        $this->freezeTime(function (): void {
            $reservation = $this->createReservation();

            Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'manual_transfer',
                'proof_image' => 'reservations/proofs/x/bukti.png',
                'status' => 'pending',
            ]);

            $reservation->update(['status' => 'waiting_verification']);
            // Simulasikan bukti diunggah 25 jam lalu (melewati ambang 24 jam).
            $reservation->forceFill(['updated_at' => now()->subHours(25)])->save();

            $this->artisan('reservations:expire-pending')->assertExitCode(0);

            $this->assertSame('cancelled', $reservation->fresh()->status);
            $this->assertSame('rejected', $reservation->payment->fresh()->status);
        });
    }

    public function test_waiting_verification_reservation_within_threshold_is_kept(): void
    {
        $this->freezeTime(function (): void {
            $reservation = $this->createReservation();

            Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'manual_transfer',
                'proof_image' => 'reservations/proofs/x/bukti.png',
                'status' => 'pending',
            ]);

            $reservation->update(['status' => 'waiting_verification']);
            // Baru 23 jam — masih di bawah ambang 24 jam.
            $reservation->forceFill(['updated_at' => now()->subHours(23)])->save();

            $this->artisan('reservations:expire-pending')->assertExitCode(0);

            $this->assertSame('waiting_verification', $reservation->fresh()->status);
            $this->assertSame('pending', $reservation->payment->fresh()->status);
        });
    }

    public function test_late_midtrans_settlement_recovers_expired_reservation_and_addon_stock(): void
    {
        Bus::fake();
        $this->freezeTime(function (): void {
            config(['services.midtrans.server_key' => 'test-server-key']);

            $reservation = $this->createReservation();
            $product = Product::create([
                'name' => 'Addon Konsistensi',
                'category' => 'tiket_masuk',
                'price' => 15000,
                'type' => 'addon',
                'stock' => 10,
            ]);
            ReservationAddon::create([
                'reservation_id' => $reservation->id,
                'product_id' => $product->id,
                'quantity' => 2,
                'price' => 15000,
            ]);

            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'method' => 'gateway',
                'provider' => 'midtrans',
                'provider_order_id' => $reservation->order_code.'-120000',
                'proof_image' => 'gateway',
                'status' => 'pending',
                'expires_at' => now()->subHour(),
            ]);

            app(ReservationCancellationService::class)->cancel($reservation, ['pending'], 'expired');
            $this->assertSame('expired', $payment->fresh()->gateway_payload['cancellation_reason']);
            $this->assertSame(12, $product->fresh()->stock);

            $payload = [
                'order_id' => $payment->provider_order_id,
                'status_code' => '200',
                'gross_amount' => '315000',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'transaction_id' => 'midtrans-transaction-1',
            ];
            $payload['signature_key'] = hash(
                'sha512',
                $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key',
            );

            app(MidtransService::class)->handleNotification($payload);

            $this->assertSame('paid', $reservation->fresh()->status);
            $this->assertSame('verified', $payment->fresh()->status);
            $this->assertSame(10, $product->fresh()->stock);
            $this->assertTrue($reservation->ticket()->exists());
            // Job e-tiket kini async via worker queue (bukan dispatchSync) —
            // pada test (queue sync) job tetap berjalan inline.
            Bus::assertDispatched(SendETicketJob::class);
        });
    }
}
