<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOccupancyPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Okupansi',
            'email' => 'admin-okt-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function unit(string $name, int $stock): Unit
    {
        return Unit::create([
            'name' => $name,
            'type' => 'glamping',
            'price' => 250000,
            'capacity' => 2,
            'stock' => $stock,
        ]);
    }

    public function test_occupancy_counts_nights_excluding_checkout_day(): void
    {
        $this->actingAs($this->admin());

        $unit = $this->unit('Tenda A', 1);
        $visitor = Visitor::create(['name' => 'Tamu Okt', 'whatsapp_number' => '081200000010']);

        Reservation::create([
            'order_code' => 'SIRES-OKT1',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'total_price' => 500000,
            'status' => 'paid',
        ]);

        $response = $this->get('/admin/occupancy?month=2026-12');

        $response->assertOk();
        $response->assertSee('Kalender Okupansi');

        $occupancy = $response->viewData('occupancy');
        // Malam 10 & 11 terisi; 12 (hari check-out) tidak.
        $this->assertSame(1, $occupancy[$unit->id][10] ?? 0);
        $this->assertSame(1, $occupancy[$unit->id][11] ?? 0);
        $this->assertSame(0, $occupancy[$unit->id][12] ?? 0);
        $this->assertSame(31, $response->viewData('daysInMonth'));
    }

    public function test_same_day_booking_occupies_its_checkin_date(): void
    {
        $this->actingAs($this->admin());

        $unit = $this->unit('Tenda C', 2);
        $visitor = Visitor::create(['name' => 'Tamu Okt 3', 'whatsapp_number' => '081200000012']);

        // Tenda harian/6 jam: check-out == check-in (same-day) —
        // regression: salinan logika malam di controller lama menghitung 0
        // malam → okupansi 0% padahal unit terisi (kasus produksi Des 2026).
        Reservation::create([
            'order_code' => 'SIRES-OKT4',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2026-12-08',
            'check_out_date' => '2026-12-08',
            'total_price' => 150000,
            'status' => 'confirmed',
        ]);

        $response = $this->get('/admin/occupancy?month=2026-12');

        $occupancy = $response->viewData('occupancy');
        $this->assertSame(1, $occupancy[$unit->id][8] ?? 0);
        $this->assertArrayNotHasKey(9, $occupancy[$unit->id] ?? []);

        // 1 slot-hari terisi dari 2×31=62 → pembulatan > 0 (bukan 0%).
        $this->assertGreaterThan(0, $response->viewData('averageOccupancy'));
    }

    public function test_cancelled_and_other_month_reservations_are_excluded(): void
    {
        $this->actingAs($this->admin());

        $unit = $this->unit('Tenda B', 2);
        $visitor = Visitor::create(['name' => 'Tamu Okt 2', 'whatsapp_number' => '081200000011']);

        Reservation::create([
            'order_code' => 'SIRES-OKT2',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2026-12-05',
            'check_out_date' => '2026-12-06',
            'total_price' => 250000,
            'status' => 'cancelled',
        ]);
        Reservation::create([
            'order_code' => 'SIRES-OKT3',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2027-01-10',
            'check_out_date' => '2027-01-11',
            'total_price' => 250000,
            'status' => 'confirmed',
        ]);

        $response = $this->get('/admin/occupancy?month=2026-12');

        $occupancy = $response->viewData('occupancy');
        $this->assertArrayNotHasKey($unit->id, $occupancy);
    }

    public function test_kasir_cannot_access_occupancy_page(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Okt',
            'email' => 'kasir-okt-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));

        $this->get('/admin/occupancy')->assertRedirect();
    }
}
