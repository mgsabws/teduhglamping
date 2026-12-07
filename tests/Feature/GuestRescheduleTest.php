<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Reservation;
use App\Models\Unit;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private function makeReservation(string $status, ?Unit $unit = null, array $package = []): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Geser',
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        return Reservation::create(array_merge([
            'order_code' => 'SIRES-GESER-'.uniqid(),
            'visitor_id' => $visitor->id,
            'unit_id' => $unit?->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_in_time' => '14:00:00',
            'check_out_date' => now()->addDays(2)->toDateString(),
            'check_out_time' => '12:00:00',
            'total_price' => 100000,
            'status' => $status,
        ], $package));
    }

    private function unit(string $name, string $type = 'alat_wisata', int $stock = 2): Unit
    {
        return Unit::create([
            'name' => $name,
            'type' => $type,
            'price' => 50000,
            'capacity' => 4,
            'stock' => $stock,
        ]);
    }

    public function test_pending_reservation_can_reschedule_keeping_duration(): void
    {
        $unit = $this->unit('Sepeda');
        $reservation = $this->makeReservation('pending', $unit);

        $newDate = now()->addDays(6)->toDateString();
        $response = $this->postJson('/status/reschedule', [
            'order_code' => $reservation->order_code,
            'new_check_in' => $newDate,
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $fresh = $reservation->fresh();
        $this->assertSame($newDate, $fresh->check_in_date->toDateString());
        $this->assertSame('14:00:00', $fresh->check_in_time);
        // Durasi 22 jam (14:00 → 12:00 besoknya) dipertahankan.
        $this->assertSame(now()->addDays(7)->toDateString(), $fresh->check_out_date->toDateString());
        $this->assertSame('12:00:00', $fresh->check_out_time);
        $this->assertSame('pending', $fresh->status);

        $log = ActivityLog::where('event', 'reservation.rescheduled')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('guest_self_reschedule', $log->properties['reason'] ?? null);
    }

    public function test_reschedule_to_full_date_is_rejected(): void
    {
        $unit = $this->unit('Kano', 'alat_wisata', 1);

        // Slot tunggal sudah diduduki reservasi lain pada tanggal target.
        $occupier = $this->makeReservation('confirmed', $unit);
        $occupier->update([
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(6)->toDateString(),
        ]);

        $reservation = $this->makeReservation('pending', $unit);

        $response = $this->postJson('/status/reschedule', [
            'order_code' => $reservation->order_code,
            'new_check_in' => now()->addDays(5)->toDateString(),
        ]);

        $response->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame(now()->addDay()->toDateString(), $reservation->fresh()->check_in_date->toDateString());
    }

    public function test_package_reschedule_keeps_package_duration(): void
    {
        $unit = $this->unit('Tenda Romantic', 'glamping', 1);
        $reservation = $this->makeReservation('pending', $unit, [
            'package_id' => 'glamping_harian_6jam',
            'package_name' => 'Harian / 6 Jam',
            'package_duration_hours' => 6,
            'check_in_time' => '08:00:00',
            'check_out_time' => '14:00:00',
        ]);

        $newDate = now()->addDays(4)->toDateString();
        $response = $this->postJson('/status/reschedule', [
            'order_code' => $reservation->order_code,
            'new_check_in' => $newDate,
        ]);

        $response->assertOk();

        $fresh = $reservation->fresh();
        $this->assertSame($newDate, $fresh->check_in_date->toDateString());
        $this->assertSame('08:00:00', $fresh->check_in_time);
        $this->assertSame('14:00:00', $fresh->check_out_time);
    }

    public function test_paid_reservation_cannot_self_reschedule(): void
    {
        $unit = $this->unit('Arung Jeram');
        $reservation = $this->makeReservation('paid', $unit);

        $response = $this->postJson('/status/reschedule', [
            'order_code' => $reservation->order_code,
            'new_check_in' => now()->addDays(3)->toDateString(),
        ]);

        $response->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame(now()->addDay()->toDateString(), $reservation->fresh()->check_in_date->toDateString());
    }

    public function test_past_date_is_rejected_by_validation(): void
    {
        $unit = $this->unit('Piket');
        $reservation = $this->makeReservation('pending', $unit);

        $this->postJson('/status/reschedule', [
            'order_code' => $reservation->order_code,
            'new_check_in' => now()->subDay()->toDateString(),
        ])->assertStatus(422);
    }

    public function test_unknown_order_code_returns_404(): void
    {
        $this->postJson('/status/reschedule', [
            'order_code' => 'SIRES-TIDAKADA',
            'new_check_in' => now()->addDays(2)->toDateString(),
        ])->assertNotFound();
    }
}