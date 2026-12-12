<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\UnitBlock;
use App\Models\User;
use App\Models\Visitor;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UnitBlockTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Blok',
            'email' => 'admin-blok-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Blok',
            'email' => 'kasir-blok-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function petugas(): User
    {
        return User::create([
            'name' => 'Petugas Blok',
            'email' => 'petugas-blok-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_CHECKIN,
        ]);
    }

    private function tenda(int $stock = 2): Unit
    {
        return Unit::create(['name' => 'Tenda Blok '.uniqid(), 'type' => 'glamping', 'price' => 300000, 'capacity' => 2, 'stock' => $stock]);
    }

    public function test_block_removes_unit_stock_from_public_calendar(): void
    {
        $tenda = $this->tenda(2);
        UnitBlock::create(['unit_id' => $tenda->id, 'date' => '2026-12-10', 'reason' => 'Acara desa']);

        $days = collect($this->getJson('/api/availability-calendar?month=2026-12')->json('days'))->keyBy('date');

        $this->assertSame(0, $days['2026-12-10']['glamping']);
        $this->assertSame(2, $days['2026-12-09']['glamping']);
        $this->assertSame(2, $days['2026-12-11']['glamping']);
    }

    public function test_range_block_covers_every_night_in_between(): void
    {
        $tenda = $this->tenda(1);
        UnitBlock::create(['unit_id' => $tenda->id, 'date' => '2026-12-10', 'date_to' => '2026-12-12']);

        $days = collect($this->getJson('/api/availability-calendar?month=2026-12')->json('days'))->keyBy('date');

        $this->assertSame(0, $days['2026-12-10']['glamping']);
        $this->assertSame(0, $days['2026-12-11']['glamping']);
        $this->assertSame(0, $days['2026-12-12']['glamping']);
        $this->assertSame(1, $days['2026-12-13']['glamping']);
    }

    public function test_blocked_units_excluded_from_availability_and_booking_window(): void
    {
        $tenda = $this->tenda(1);
        UnitBlock::create(['unit_id' => $tenda->id, 'date' => '2026-12-10']);

        $svc = app(AvailabilityService::class);
        $checkIn = Carbon::parse('2026-12-10 14:00:00', 'Asia/Jakarta');
        $checkOut = Carbon::parse('2026-12-11 12:00:00', 'Asia/Jakarta');

        $this->assertSame([$tenda->id], $svc->blockedUnitIds($checkIn, $checkOut));
        $this->assertNull($svc->availableUnits($checkIn, $checkOut, 'glamping')->firstWhere('id', $tenda->id));

        // Stay same-day (tenda 6 jam) juga kena blokir hari itu.
        $sixHourIn = Carbon::parse('2026-12-10 08:00:00', 'Asia/Jakarta');
        $sixHourOut = Carbon::parse('2026-12-10 14:00:00', 'Asia/Jakarta');
        $this->assertSame([$tenda->id], $svc->blockedUnitIds($sixHourIn, $sixHourOut));

        // Tanggal di luar blokir: aman.
        $otherIn = Carbon::parse('2026-12-15 14:00:00', 'Asia/Jakarta');
        $otherOut = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');
        $this->assertSame([], $svc->blockedUnitIds($otherIn, $otherOut));
    }

    public function test_admin_can_create_and_cancel_block_with_audit(): void
    {
        $tenda = $this->tenda();
        $this->actingAs($this->admin());

        $this->post('/admin/unit-blocks', [
            'unit_id' => $tenda->id,
            'date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'date_to' => now('Asia/Jakarta')->addDays(4)->toDateString(),
            'reason' => 'Maintenance tenda',
        ])->assertRedirect(route('admin.occupancy'));

        $this->assertSame(1, UnitBlock::query()->count());
        $this->assertSame(1, ActivityLog::where('event', 'unit.blocked')->count());

        // Halaman okupansi menampilkan blokir aktif.
        $this->get('/admin/occupancy')->assertOk()->assertSee('Maintenance tenda')->assertSee('Blokir Tanggal');

        $block = UnitBlock::query()->firstOrFail();
        $this->actingAs($this->admin())
            ->delete('/admin/unit-blocks/'.$block->id)
            ->assertRedirect(route('admin.occupancy'));

        $this->assertSame(0, UnitBlock::query()->count());
        $this->assertSame(1, ActivityLog::where('event', 'unit.unblocked')->count());
    }

    public function test_admin_occupancy_shows_ongoing_range_blocks(): void
    {
        $tenda = $this->tenda();
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $block = UnitBlock::create([
            'unit_id' => $tenda->id,
            'date' => Carbon::now('Asia/Jakarta')->subDay()->toDateString(),
            'date_to' => Carbon::now('Asia/Jakarta')->addDay()->toDateString(),
            'reason' => 'Blok multi-day aktif',
        ]);

        $response = $this->actingAs($this->admin())
            ->get('/admin/occupancy?month='.substr($today, 0, 7))
            ->assertOk();

        $this->assertTrue($response->viewData('blocks')->contains('id', $block->id));
        $this->assertSame(
            'Blok multi-day aktif',
            $response->viewData('blockedDays')[$tenda->id][Carbon::now('Asia/Jakarta')->day] ?? null,
        );
    }

    public function test_block_validation_rejects_past_date(): void
    {
        $tenda = $this->tenda();
        $this->actingAs($this->admin());

        $this->post('/admin/unit-blocks', [
            'unit_id' => $tenda->id,
            'date' => now('Asia/Jakarta')->subDay()->toDateString(),
        ])->assertSessionHasErrors('date');

        $this->assertSame(0, UnitBlock::query()->count());
    }

    public function test_kasir_cannot_manage_blocks(): void
    {
        $tenda = $this->tenda();
        $block = UnitBlock::create(['unit_id' => $tenda->id, 'date' => now('Asia/Jakarta')->addDays(2)->toDateString()]);

        $this->actingAs($this->kasir());
        $this->post('/admin/unit-blocks', ['unit_id' => $tenda->id, 'date' => now('Asia/Jakarta')->addDays(5)->toDateString()])->assertRedirect();
        $this->delete('/admin/unit-blocks/'.$block->id)->assertRedirect();

        $this->assertSame(1, UnitBlock::query()->count());
    }

    public function test_existing_reservation_checkin_still_works_when_unit_gets_blocked_afterwards(): void
    {
        // Reservasi paid dibuat SEBELUM blokir — check-in tidak boleh gagal
        // karena blokir (blokir hanya menahan booking baru).
        $tenda = $this->tenda(1);
        $visitor = Visitor::create(['name' => 'Tamu Blok', 'whatsapp_number' => '0812'.random_int(1000000, 9999999)]);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-BLK-'.strtoupper(bin2hex(random_bytes(3))),
            'visitor_id' => $visitor->id,
            'unit_id' => $tenda->id,
            'check_in_date' => now('Asia/Jakarta')->toDateString(),
            'check_in_time' => '14:00:00',
            'check_out_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'check_out_time' => '12:00:00',
            'total_price' => 300000,
            'status' => 'paid',
        ]);
        Ticket::create(['reservation_id' => $reservation->id, 'unique_hash_sha256' => bin2hex(random_bytes(32))]);

        UnitBlock::create(['unit_id' => $tenda->id, 'date' => now('Asia/Jakarta')->toDateString(), 'reason' => 'Darurat']);

        $this->actingAs($this->petugas())
            ->postJson('/api/checkin/validate', ['order_code' => $reservation->order_code])
            ->assertOk();

        $this->assertTrue((bool) $reservation->fresh()->ticket->is_used);
    }
}
