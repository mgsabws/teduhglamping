<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Unit;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function seedUnits(): array
    {
        $glamping = Unit::create(['name' => 'Tenda A', 'type' => 'glamping', 'price' => 300000, 'capacity' => 2, 'stock' => 2]);
        $aula = Unit::create(['name' => 'Aula B', 'type' => 'aula', 'price' => 5000000, 'capacity' => 100, 'stock' => 1]);

        return [$glamping, $aula];
    }

    private function reserve(int $unitId, string $checkIn, string $checkOut, string $status = 'confirmed'): Reservation
    {
        $visitor = Visitor::create(['name' => 'Tamu Kal', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);

        return Reservation::create([
            'order_code' => 'SIRES-KAL-'.uniqid(),
            'visitor_id' => $visitor->id,
            'unit_id' => $unitId,
            'check_in_date' => $checkIn,
            'check_in_time' => '14:00:00',
            'check_out_date' => $checkOut,
            'check_out_time' => '12:00:00',
            'total_price' => 300000,
            'status' => $status,
        ]);
    }

    public function test_calendar_returns_all_days_of_requested_month(): void
    {
        $this->seedUnits();

        $response = $this->getJson('/api/availability-calendar?month=2027-02');

        $response->assertOk()
            ->assertJsonPath('month', '2027-02');

        $days = $response->json('days');
        $this->assertCount(28, $days); // Februari 2027 (bukan kabisat)
        $this->assertSame('2027-02-01', $days[0]['date']);
        $this->assertSame(2, $days[0]['glamping']);
        $this->assertSame(1, $days[0]['aula']);
        $this->assertSame(['glamping' => 2, 'aula' => 1], $response->json('totals'));
    }

    public function test_booked_nights_reduce_remaining_slots_excluding_checkout_day(): void
    {
        [$glamping] = $this->seedUnits();
        $this->reserve($glamping->id, '2026-12-10', '2026-12-12');

        $response = $this->getJson('/api/availability-calendar?month=2026-12');

        $days = collect($response->json('days'))->keyBy('date');

        // Malam 10 & 11 terisi (1 dari 2 slot); hari check-out 12 bebas.
        $this->assertSame(1, $days['2026-12-10']['glamping']);
        $this->assertSame(1, $days['2026-12-11']['glamping']);
        $this->assertSame(2, $days['2026-12-12']['glamping']);
        $this->assertSame(2, $days['2026-12-09']['glamping']);
    }

    public function test_last_night_of_month_counts_checkin_on_final_day(): void
    {
        [$glamping] = $this->seedUnits();

        // Malam 31 Des ditempati check-in 31 Des → check-out 1 Jan.
        $this->reserve($glamping->id, '2026-12-31', '2027-01-01');

        $days = collect($this->getJson('/api/availability-calendar?month=2026-12')->json('days'))->keyBy('date');

        // Regression: filter '<' lama membuat malam 31 terhitung tersedia.
        $this->assertSame(1, $days['2026-12-31']['glamping']);
        $this->assertSame(2, $days['2026-12-30']['glamping']);
    }

    public function test_all_rental_types_including_alat_are_counted(): void
    {
        [$glamping, $aula] = $this->seedUnits();
        $this->reserve($glamping->id, '2026-12-05', '2026-12-06', 'cancelled');

        $alat = Unit::create(['name' => 'Alat C', 'type' => 'alat_wisata', 'price' => 50000, 'capacity' => 4, 'stock' => 3]);
        $this->reserve($alat->id, '2026-12-05', '2026-12-06');

        $response = $this->getJson('/api/availability-calendar?month=2026-12');

        $days = collect($response->json('days'))->keyBy('date');
        $this->assertSame(2, $days['2026-12-05']['glamping']);
        $this->assertSame(1, $days['2026-12-05']['aula']);
        // Alat wisata kini ikut kalender publik: stok 3 − 1 reservasi = 2.
        $this->assertSame(2, $days['2026-12-05']['alat_wisata']);
        $response->assertJsonPath('totals.alat_wisata', 3);
    }

    public function test_same_day_booking_occupies_its_checkin_date(): void
    {
        [$glamping, $aula] = $this->seedUnits();

        // Tenda harian/6 jam: check-out == check-in (kasus produksi nyata).
        $this->reserve($glamping->id, '2026-12-08', '2026-12-08');
        // Data terbalik (check-out < check-in) juga menempati hari check-in.
        $this->reserve($aula->id, '2026-12-09', '2026-12-08');

        $days = collect($this->getJson('/api/availability-calendar?month=2026-12')->json('days'))->keyBy('date');

        // Regression: reservasi same-day dulu terhitung 0 malam → kalender
        // menampilkan penuh padahal booking ditolak bookedCountPerUnit().
        $this->assertSame(1, $days['2026-12-08']['glamping']);
        $this->assertSame(2, $days['2026-12-07']['glamping']);
        $this->assertSame(2, $days['2026-12-09']['glamping']);
        $this->assertSame(0, $days['2026-12-09']['aula']);
        $this->assertSame(1, $days['2026-12-10']['aula']);
    }

    public function test_same_day_booking_on_first_of_month_is_counted(): void
    {
        [, $aula] = $this->seedUnits();

        // Filter bulan lama '>' mengecualikan check_out == tanggal 1.
        $this->reserve($aula->id, '2026-12-01', '2026-12-01');

        $days = collect($this->getJson('/api/availability-calendar?month=2026-12')->json('days'))->keyBy('date');

        $this->assertSame(0, $days['2026-12-01']['aula']);
    }

    public function test_invalid_month_is_rejected(): void
    {
        $this->getJson('/api/availability-calendar?month=bukan-tanggal')->assertStatus(422);
    }

    public function test_homepage_renders_availability_section(): void
    {
        $this->get('/')->assertOk()->assertSee('Ketersediaan Bulan Ini');
    }
}
