<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\Unit;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckinPrepTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(): User
    {
        return User::create([
            'name' => 'Petugas Prep',
            'email' => 'prep-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_CHECKIN,
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Prep',
            'email' => 'kasir-prep-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function reservation(string $status, string $in, string $out, ?int $unitId = null, ?int $durationHours = null): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Prep '.uniqid(),
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        return Reservation::create([
            'order_code' => 'SIRES-PREP-'.strtoupper(bin2hex(random_bytes(3))),
            'visitor_id' => $visitor->id,
            'unit_id' => $unitId,
            'check_in_date' => $in,
            'check_in_time' => '14:00:00',
            'check_out_date' => $out,
            'check_out_time' => '12:00:00',
            'package_duration_hours' => $durationHours,
            'total_price' => 100000,
            'status' => $status,
        ]);
    }

    public function test_prep_aggregates_units_addons_and_arrivals_for_a_date(): void
    {
        $this->actingAs($this->kasir());

        $tenda = Unit::create(['name' => 'Tenda Prep', 'type' => 'glamping', 'price' => 300000, 'capacity' => 2, 'stock' => 6]);
        $aula = Unit::create(['name' => 'Aula Prep', 'type' => 'aula', 'price' => 1500000, 'capacity' => 100, 'stock' => 1]);
        $alat = Unit::create(['name' => 'Set Alat Prep', 'type' => 'alat_wisata', 'price' => 50000, 'capacity' => 4, 'stock' => 10]);

        $tiket = Product::create(['name' => 'Tiket Prep', 'category' => 'tiket_masuk', 'price' => 5000, 'type' => 'addon', 'stock' => 100]);
        $nasi = Product::create(['name' => 'Nasi Prep', 'category' => 'makanan', 'price' => 10000, 'type' => 'addon', 'stock' => 100]);

        // Menginap 10→12 Des (menempati malam 11) + add-on tiket ×2, nasi ×4.
        $menginap = $this->reservation('paid', '2026-12-10', '2026-12-12', $tenda->id);
        ReservationAddon::create(['reservation_id' => $menginap->id, 'product_id' => $tiket->id, 'quantity' => 2, 'price' => $tiket->price]);
        ReservationAddon::create(['reservation_id' => $menginap->id, 'product_id' => $nasi->id, 'quantity' => 4, 'price' => $nasi->price]);

        // Tenda same-day 6 jam 11 Des (menempati malam check-in) + nasi ×1.
        $sameday = $this->reservation('confirmed', '2026-12-11', '2026-12-11', $tenda->id, 6);
        ReservationAddon::create(['reservation_id' => $sameday->id, 'product_id' => $nasi->id, 'quantity' => 1, 'price' => $nasi->price]);

        // Aula & set alat menempati malam 11.
        $this->reservation('confirmed', '2026-12-11', '2026-12-12', $aula->id);
        $this->reservation('paid', '2026-12-11', '2026-12-13', $alat->id);

        // Kedatangan tiket-only (tanpa unit) di tanggal 11.
        $this->reservation('paid', '2026-12-11', '2026-12-11', null);

        // Dibatalkan — tidak boleh terhitung di mana pun.
        $this->reservation('cancelled', '2026-12-11', '2026-12-12', $tenda->id);

        $response = $this->getJson('/api/prep?date=2026-12-11');

        $response->assertOk()->assertJsonPath('date', '2026-12-11');

        // Unit terisi malam 11: Tenda ×2 (menginap + same-day), Aula ×1, Alat ×1.
        $units = collect($response->json('units'))->keyBy('name');
        $this->assertSame(2, $units['Tenda Prep']['booked']);
        $this->assertSame(6, $units['Tenda Prep']['stock']);
        $this->assertSame(1, $units['Aula Prep']['booked']);
        $this->assertSame(1, $units['Set Alat Prep']['booked']);
        $this->assertCount(3, $units);

        // Rincian menginap malam 11: 4 reservasi ber-unit (tiket-only tanpa
        // unit tidak masuk; cancelled dikecualikan).
        $staying = collect($response->json('staying'));
        $this->assertCount(4, $staying);
        $samedayStay = $staying->firstWhere('order_code', $sameday->order_code);
        $menginapStay = $staying->firstWhere('order_code', $menginap->order_code);
        $this->assertNotNull($samedayStay);
        $this->assertSame('6 jam', $samedayStay['duration']);
        $this->assertSame('glamping', $samedayStay['unit_type']);
        $this->assertSame('14:00', $samedayStay['check_in_time']);

        // Add-on per reservasi (rincian bahan untuk dapur per tamu).
        $this->assertSame(6, $menginapStay['addon_total']);
        $names = array_column($menginapStay['addons'], 'name');
        $this->assertContains('Tiket Prep', $names);
        $this->assertContains('Nasi Prep', $names);
        $this->assertSame(1, $samedayStay['addon_total']);
        $this->assertSame([], $staying->firstWhere('unit_name', 'Aula Prep')['addons']);

        // Agregat add-on: tiket 2; nasi 4+1=5.
        $addons = collect($response->json('addons'))->keyBy('name');
        $this->assertSame(2, $addons['Tiket Prep']['qty']);
        $this->assertSame(5, $addons['Nasi Prep']['qty']);

        // Kedatangan 11 Des: same-day + aula + alat + tiket-only (cancelled dikecualikan).
        $arrivals = collect($response->json('arrivals'));
        $this->assertCount(4, $arrivals);
        $this->assertNotNull($arrivals->firstWhere('unit_name', 'Tiket Masuk'));
        $this->assertSame('6 jam', $arrivals->firstWhere('order_code', $sameday->order_code)['duration']);
        $this->assertTrue($arrivals->every(fn ($a) => $a['duration'] === 'Menginap' || $a['duration'] === '6 jam'));
        $this->assertFalse($arrivals->contains(fn ($a) => $a['status'] === 'cancelled'));
    }

    public function test_prep_is_kasir_only_and_defaults_to_today(): void
    {
        // Kasir: akses API + default tanggal hari ini.
        $this->actingAs($this->kasir());

        $response = $this->getJson('/api/prep');

        $response->assertOk();
        $this->assertSame(now('Asia/Jakarta')->toDateString(), $response->json('date'));

        // Kasir makanan (dapur) — agregat bahan add-on.
        $this->actingAs(User::create([
            'name' => 'Kasir Mkn Prep',
            'email' => 'kasir-mkn-prep-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR_MAKANAN,
        ]));
        $this->getJson('/api/prep')->assertOk();

        // Check-in TIDAK lagi punya akses (persiapan = wilayah kasir saja).
        $this->actingAs($this->petugas());
        $this->getJson('/api/prep')->assertForbidden();
    }

    public function test_persiapan_page_is_kasir_only(): void
    {
        // Halaman /persiapan: kasir & kasir makanan boleh; check-in ditolak
        // (redirect) — view & logika persiapan cukup di dalam kasir.
        $this->actingAs($this->kasir());
        $this->get('/persiapan')->assertOk()
            ->assertSee('Persiapan Harian')
            ->assertSee('Cetak')              // tombol cetak lembar tempel
            ->assertSee('PERSIAPAN HARIAN');  // judul khusus cetak

        $this->actingAs($this->petugas());
        $this->get('/persiapan')->assertRedirect();

        // Halaman pesanan check-in: render tanpa tautan Persiapan.
        $this->get('/checkin/pesanan')->assertOk()->assertDontSee('Persiapan Harian');
        $this->actingAs($this->kasir());
        $this->get('/checkin/pesanan')->assertRedirect();
    }

    public function test_guest_cannot_access_prep_page(): void
    {
        $this->get('/persiapan')->assertRedirect();
    }
}
