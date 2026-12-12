<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Unit;
use App\Models\Visitor;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationStayDatetimeTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(array $overrides = []): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Stay',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        $unit = Unit::create([
            'name' => 'Tensa '.uniqid(),
            'type' => 'glamping',
            'price' => 300000,
            'capacity' => 2,
            'stock' => 2,
        ]);

        // Use future dates to ensure check_out_at > now() for availability queries
        $checkInDate = now('Asia/Jakarta')->addDays(5)->toDateString();
        $checkOutDate = now('Asia/Jakarta')->addDays(7)->toDateString();

        return Reservation::create(array_merge([
            'order_code' => 'SIRES-STAY-'.uniqid(),
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => $checkInDate,
            'check_in_time' => '14:00:00',
            'check_out_date' => $checkOutDate,
            'check_out_time' => '12:00:00',
            'total_price' => 600000,
            'status' => 'confirmed',
        ], $overrides));
    }

    public function test_stay_datetimes_derived_on_create(): void
    {
        $reservation = $this->makeReservation();

        $expectedCheckIn = $reservation->check_in_date->format('Y-m-d').' 14:00:00';
        $expectedCheckOut = $reservation->check_out_date->format('Y-m-d').' 12:00:00';

        $this->assertSame($expectedCheckIn, $reservation->check_in_at->toDateTimeString());
        $this->assertSame($expectedCheckOut, $reservation->check_out_at->toDateTimeString());
    }

    public function test_stay_datetimes_rederived_on_update(): void
    {
        $reservation = $this->makeReservation();

        $originalCheckOut = $reservation->check_out_date->format('Y-m-d').' 12:00:00';

        $reservation->update(['check_in_date' => '2027-01-05', 'check_in_time' => '09:30:00']);

        $fresh = $reservation->fresh();
        $this->assertSame('2027-01-05 09:30:00', $fresh->check_in_at->toDateTimeString());
        // check_out tidak ikut berubah.
        $this->assertSame($originalCheckOut, $fresh->check_out_at->toDateTimeString());
    }

    public function test_availability_queries_use_derived_columns(): void
    {
        $reservation = $this->makeReservation();
        $service = app(AvailabilityService::class);

        // Use the reservation's actual dates for overlap check
        $checkIn = Carbon::parse($reservation->check_in_date->format('Y-m-d').' 14:00:00', 'Asia/Jakarta');
        $checkOut = Carbon::parse($reservation->check_out_date->format('Y-m-d').' 12:00:00', 'Asia/Jakarta');

        // Overlap with the reservation → 1 booking
        $booked = $service->bookedCountPerUnit($checkIn, $checkOut);
        $this->assertSame(1, $booked[$reservation->unit_id] ?? 0);

        // Non-overlapping interval → 0
        $none = $service->bookedCountPerUnit(
            Carbon::parse('2027-06-01 14:00:00', 'Asia/Jakarta'),
            Carbon::parse('2027-06-02 12:00:00', 'Asia/Jakarta'),
        );
        $this->assertSame(0, $none[$reservation->unit_id] ?? 0);

        $this->assertSame(1, $service->remainingCapacity($reservation->unit_id, $checkIn, $checkOut));
    }
}
