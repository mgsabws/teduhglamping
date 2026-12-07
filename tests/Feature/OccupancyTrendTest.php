<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OccupancyTrendTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_trend_shows_six_months_with_current_month_occupied(): void
    {
        $this->actingAs(User::create([
            'name' => 'Admin Tren',
            'email' => 'admin-tren-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]));

        Unit::create(['name' => 'Tenda Tren', 'type' => 'glamping', 'price' => 300000, 'capacity' => 2, 'stock' => 2]);
        Unit::create(['name' => 'Aula Tren', 'type' => 'aula', 'price' => 1500000, 'capacity' => 100, 'stock' => 1]);

        $monthStart = Carbon::now('Asia/Jakarta')->startOfMonth();
        $visitor = Visitor::create(['name' => 'Tamu Tren', 'whatsapp_number' => '081200000090']);
        Reservation::create([
            'order_code' => 'SIRES-TREN-'.uniqid(),
            'visitor_id' => $visitor->id,
            'unit_id' => Unit::where('type', 'glamping')->value('id'),
            'check_in_date' => $monthStart->copy()->addDays(5)->toDateString(),
            'check_out_date' => $monthStart->copy()->addDays(8)->toDateString(),
            'total_price' => 900000,
            'status' => 'confirmed',
        ]);

        $response = $this->get('/admin');

        $response->assertOk()->assertSee('Tren Okupansi 6 Bulan');

        $trend = $response->viewData('occupancyTrend');
        $this->assertCount(6, $trend);

        // Bulan berjalan terisi (3 malam); 5 bulan sebelumnya nol.
        $current = end($trend);
        $this->assertGreaterThan(0, $current['value']);
        foreach (array_slice($trend, 0, 5) as $month) {
            $this->assertSame(0, $month['value']);
        }
    }

    public function test_trend_zero_when_no_units(): void
    {
        $this->actingAs(User::create([
            'name' => 'Admin Kosong',
            'email' => 'admin-kosong-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]));

        $trend = $this->get('/admin')->viewData('occupancyTrend');

        $this->assertCount(6, $trend);
        foreach ($trend as $month) {
            $this->assertSame(0, $month['value']);
        }
    }
}
