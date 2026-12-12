<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OccupancyTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Tracker',
            'email' => 'admin-tracker-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Tracker',
            'email' => 'kasir-tracker-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function tenda(int $stock = 2): Unit
    {
        return Unit::create(['name' => 'Tenda Tracker '.uniqid(), 'type' => 'glamping', 'price' => 350000, 'capacity' => 2, 'stock' => $stock]);
    }

    private function stay(Unit $unit, string $status, array $dates = []): Reservation
    {
        $visitor = Visitor::create(['name' => 'Tamu '.uniqid(), 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);

        return Reservation::create(array_merge([
            'order_code' => 'SIRES-TRK-'.strtoupper(bin2hex(random_bytes(3))),
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2026-12-08',
            'check_in_time' => '14:00:00',
            'check_out_date' => '2026-12-09',
            'check_out_time' => '12:00:00',
            'total_price' => 350000,
            'status' => $status,
        ], $dates));
    }

    public function test_tracker_marks_occupied_booked_and_free_slots(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 09:00:00', 'Asia/Jakarta'));

        $unit = $this->tenda(2);

        // Slot 1: masih menginap (check-out hari ini 12:00 → sisa 3 jam).
        $this->stay($unit, 'checked_in');
        // Slot 2: dipesan hari ini, check-in 14:00.
        $this->stay($unit, 'paid', ['check_in_time' => '14:00:00', 'check_out_date' => '2026-12-10', 'check_out_time' => '12:00:00']);

        $response = $this->actingAs($this->admin())->getJson('/admin/occupancy/tracker');

        $response->assertOk();
        $slots = $response->json('slots');
        $this->assertCount(2, $slots);

        $this->assertSame('occupied', $slots[0]['status']);
        $this->assertStringContainsString('12:00', $slots[0]['expires_at']); // label format d M Y H:i
        $this->assertSame('3 jam', $slots[0]['remaining']);
        $this->assertNotNull($slots[0]['guest']);

        $this->assertSame('booked', $slots[1]['status']);
        $this->assertNotNull($slots[1]['checkin_label']);

        $summary = $response->json('summary');
        $this->assertSame(['occupied' => 1, 'booked' => 1, 'free' => 0, 'capacity' => 2], $summary);
    }

    public function test_scanned_confirmed_reservation_counts_as_in_use(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 09:00:00', 'Asia/Jakarta'));

        $unit = $this->tenda(2);

        // Scan gate mengubah paid → confirmed (bukan 'checked_in'), tetapi
        // tiketnya sudah is_used — harus tampil SEDANG DIGUNAKAN, bukan DIPESAN.
        $scanned = $this->stay($unit, 'confirmed', [
            'check_in_date' => '2026-12-09',
            'check_out_date' => '2026-12-10',
            'check_out_time' => '12:00:00',
        ]);
        Ticket::create([
            'reservation_id' => $scanned->id,
            'unique_hash_sha256' => bin2hex(random_bytes(32)),
            'is_used' => true,
            'used_at' => now(),
        ]);

        // Yang belum di-scan tetap DIPESAN.
        $this->stay($unit, 'confirmed', [
            'check_in_date' => '2026-12-09',
            'check_out_date' => '2026-12-10',
            'check_out_time' => '12:00:00',
        ]);

        $response = $this->actingAs($this->admin())->getJson('/admin/occupancy/tracker');
        $slots = $response->json('slots');

        $this->assertSame('occupied', $slots[0]['status']);
        $this->assertSame('booked', $slots[1]['status']);
        $this->assertSame(['occupied' => 1, 'booked' => 1, 'free' => 0, 'capacity' => 2], $response->json('summary'));
    }

    public function test_checked_in_past_checkout_still_occupied_with_warning(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 09:00:00', 'Asia/Jakarta'));

        $unit = $this->tenda(1);
        $this->stay($unit, 'checked_in', ['check_in_date' => '2026-12-07', 'check_out_date' => '2026-12-08', 'check_out_time' => '12:00:00']);

        $slots = $this->actingAs($this->admin())->getJson('/admin/occupancy/tracker')->json('slots');

        $this->assertSame('occupied', $slots[0]['status']);
        $this->assertSame('LEWAT WAKTU', $slots[0]['remaining']);
    }

    public function test_same_day_paid_past_checkout_frees_slot_and_future_booking_ignored(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 09:00:00', 'Asia/Jakarta'));

        $unit = $this->tenda(1);

        // Same-day paid yang jam check-out-nya sudah lewat → slot bebas.
        $this->stay($unit, 'paid', ['check_in_date' => '2026-12-09', 'check_in_time' => '06:00:00', 'check_out_date' => '2026-12-09', 'check_out_time' => '08:00:00']);
        // Booking besok → belum menempati slot hari ini.
        $this->stay($unit, 'paid', ['check_in_date' => '2026-12-10', 'check_out_date' => '2026-12-11']);

        $response = $this->actingAs($this->admin())->getJson('/admin/occupancy/tracker');
        $slots = $response->json('slots');

        $this->assertSame('free', $slots[0]['status']);
        $this->assertSame(['occupied' => 0, 'booked' => 0, 'free' => 1, 'capacity' => 1], $response->json('summary'));
    }

    public function test_page_renders_tracker_and_kasir_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/occupancy')->assertOk()->assertSee('Tracker Kamar Glamping');
        $this->getJson('/admin/occupancy/tracker')->assertOk();

        $this->actingAs($this->kasir());
        $this->get('/admin/occupancy/tracker')->assertRedirect();
    }
}
