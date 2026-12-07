<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Unit;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestRebookTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(?Unit $unit = null): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Ulang',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        return Reservation::create([
            'order_code' => 'SIRES-REBOOK-'.uniqid(),
            'visitor_id' => $visitor->id,
            'unit_id' => $unit?->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => now()->toDateString(),
            'total_price' => 90000,
            'status' => 'checked_out',
        ]);
    }

    public function test_status_returns_unit_rebook_url(): void
    {
        $unit = Unit::create(['name' => 'Tenda U', 'type' => 'glamping', 'price' => 300000, 'capacity' => 2, 'stock' => 1]);
        $reservation = $this->makeReservation($unit);

        $this->postJson('/status', ['order_code' => $reservation->order_code])
            ->assertOk()
            ->assertJsonPath('rebook_url', fn ($url) => str_contains($url, '/checkout?unit_id='.$unit->id));
    }

    public function test_status_returns_ticket_tab_rebook_url_without_unit(): void
    {
        $reservation = $this->makeReservation(null);

        $this->postJson('/status', ['order_code' => $reservation->order_code])
            ->assertOk()
            ->assertJsonPath('rebook_url', fn ($url) => str_ends_with($url, '/checkout?tab=tiket'));
    }
}