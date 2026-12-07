<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestSelfCancelTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(string $status, string $orderCode = 'SIRES-GUEST1'): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Batal',
            'whatsapp_number' => '081200001111',
        ]);

        return Reservation::create([
            'order_code' => $orderCode,
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 50000,
            'status' => $status,
        ]);
    }

    public function test_guest_can_cancel_pending_reservation_and_stock_is_restored(): void
    {
        $reservation = $this->makeReservation('pending');
        $product = Product::create([
            'name' => 'Keripik',
            'category' => 'makanan',
            'price' => 10000,
            'type' => 'addon',
            'stock' => 8,
        ]);
        ReservationAddon::create([
            'reservation_id' => $reservation->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'price' => 10000,
        ]);

        $response = $this->postJson('/status/cancel', ['order_code' => $reservation->order_code]);

        $response->assertOk()->assertJsonPath('message', fn ($m) => str_contains($m, 'berhasil dibatalkan'));

        $this->assertSame('cancelled', $reservation->fresh()->status);
        $this->assertSame(11, $product->fresh()->stock);

        $log = ActivityLog::where('event', 'reservation.cancelled')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('guest_self_cancel', $log->properties['reason'] ?? null);
    }

    public function test_paid_reservation_cannot_be_self_cancelled(): void
    {
        $reservation = $this->makeReservation('paid', 'SIRES-GUEST2');

        $response = $this->postJson('/status/cancel', ['order_code' => $reservation->order_code]);

        $response->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'tidak bisa dibatalkan mandiri'));
        $this->assertSame('paid', $reservation->fresh()->status);
    }

    public function test_waiting_verification_reservation_cannot_be_self_cancelled(): void
    {
        $reservation = $this->makeReservation('waiting_verification', 'SIRES-GUEST3');

        $response = $this->postJson('/status/cancel', ['order_code' => $reservation->order_code]);

        $response->assertStatus(422);
        $this->assertSame('waiting_verification', $reservation->fresh()->status);
    }

    public function test_unknown_order_code_returns_404(): void
    {
        $response = $this->postJson('/status/cancel', ['order_code' => 'SIRES-TIDAKADA']);

        $response->assertNotFound();
    }

    public function test_cancelled_reservation_cannot_be_cancelled_again(): void
    {
        $reservation = $this->makeReservation('pending', 'SIRES-GUEST4');

        $this->postJson('/status/cancel', ['order_code' => $reservation->order_code])->assertOk();
        $this->postJson('/status/cancel', ['order_code' => $reservation->order_code])->assertStatus(422);
    }
}