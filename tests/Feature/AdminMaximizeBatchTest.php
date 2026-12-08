<?php

namespace Tests\Feature;

use App\Models\Unit;
use App\Models\UnitBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminMaximizeBatchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Max',
            'email' => 'admin-max-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_dashboard_shows_room_tracker_summary(): void
    {
        Unit::create(['name' => 'Tenda Max', 'type' => 'glamping', 'price' => 350000, 'capacity' => 2, 'stock' => 6]);

        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertOk()
            ->assertSee('Tracker Kamar Glamping')
            ->assertSee('🟢 6 bebas');
    }

    public function test_occupancy_calendar_marks_blocked_days(): void
    {
        $unit = Unit::create(['name' => 'Tenda Max Blok', 'type' => 'glamping', 'price' => 350000, 'capacity' => 2, 'stock' => 2]);

        // Hari terakhir bulan berjalan — selalu di dalam bulan tampil (aman
        // dijalankan di tanggal berapa pun, termasuk akhir bulan).
        $blockDate = Carbon::now('Asia/Jakarta')->copy()->endOfMonth()->toDateString();
        UnitBlock::create(['unit_id' => $unit->id, 'date' => $blockDate, 'reason' => 'Acara desa']);

        $month = Carbon::now('Asia/Jakarta')->format('Y-m');
        $response = $this->actingAs($this->admin())->get('/admin/occupancy?month='.$month);

        $response->assertOk()
            ->assertSee('🚫')
            ->assertSee('TIDAK BISA DIBOOKING');
    }

    public function test_public_calendar_response_is_cached(): void
    {
        Unit::create(['name' => 'Tenda Max Cache', 'type' => 'glamping', 'price' => 350000, 'capacity' => 2, 'stock' => 3]);

        $month = Carbon::now('Asia/Jakarta')->format('Y-m');

        $this->getJson('/api/availability-calendar?month='.$month)->assertOk();

        $this->assertTrue(Cache::has('availability-calendar-'.$month));
    }
}
