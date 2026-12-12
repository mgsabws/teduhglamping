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

    public function test_new_rental_unit_created_via_admin_appears_in_occupancy_automatically(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/api/admin/units', [
            'name' => 'Alat Baru Otomatis',
            'type' => 'alat_wisata',
            'price' => 75000,
            'capacity' => 2,
            'stock' => 4,
        ])->assertStatus(201);

        // Tanpa konfigurasi tambahan: unit baru langsung masuk kalender okupansi.
        $this->get('/admin/occupancy?month='.now('Asia/Jakarta')->format('Y-m'))
            ->assertOk()
            ->assertSee('Alat Baru Otomatis');
    }

    public function test_all_rental_types_are_listed_in_occupancy(): void
    {
        $this->actingAs($this->admin());

        $unit = Unit::create([
            'name' => 'Alat Wisata Pendakian',
            'type' => 'alat_wisata',
            'price' => 150000,
            'capacity' => 4,
            'stock' => 3,
        ]);
        $visitor = Visitor::create(['name' => 'Tamu Alat', 'whatsapp_number' => '081200000077']);

        Reservation::create([
            'order_code' => 'SIRES-ALAT1',
            'visitor_id' => $visitor->id,
            'unit_id' => $unit->id,
            'check_in_date' => '2026-12-20',
            'check_out_date' => '2026-12-21',
            'total_price' => 150000,
            'status' => 'paid',
        ]);

        $response = $this->get('/admin/occupancy?month=2026-12');

        $response->assertOk()->assertSee('Alat Wisata Pendakian');
        $occupancy = $response->viewData('occupancy');
        $this->assertSame(1, $occupancy[$unit->id][20] ?? 0);
        $this->assertSame(0, $occupancy[$unit->id][21] ?? 0);
    }

    public function test_unverified_orders_are_not_counted_as_occupancy(): void
    {
        $this->actingAs($this->admin());

        $unit = $this->unit('Tenda Verifikasi', 1);
        $visitor = Visitor::create(['name' => 'Tamu Belum Lunas', 'whatsapp_number' => '081200000099']);

        foreach (['pending', 'waiting_verification'] as $i => $status) {
            Reservation::create([
                'order_code' => 'SIRES-UNVER-'.$i,
                'visitor_id' => $visitor->id,
                'unit_id' => $unit->id,
                'check_in_date' => '2026-12-15',
                'check_out_date' => '2026-12-16',
                'total_price' => 300000,
                'status' => $status,
            ]);
        }

        $response = $this->get('/admin/occupancy?month=2026-12');

        // Order belum terverifikasi TIDAK dilaporkan terisi (meski tetap
        // menahan slot di kalender ketersediaan).
        $this->assertArrayNotHasKey($unit->id, $response->viewData('occupancy'));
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
