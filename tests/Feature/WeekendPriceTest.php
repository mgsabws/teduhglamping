<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PosTransactionDetail;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WeekendPriceTest extends TestCase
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
            'name' => 'Admin Weekend',
            'email' => 'admin-weekend-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Weekend',
            'email' => 'kasir-weekend-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function product(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Produk Weekend '.uniqid(),
            'category' => 'minuman',
            'price' => 10000,
            'type' => 'pos',
            'stock' => 10,
        ], $overrides));
    }

    public function test_price_for_date_uses_weekend_price_only_on_fri_sat_sun(): void
    {
        $product = $this->product(['weekend_price' => 15000]);

        // 11 Des 2026 = Jumat, 12 = Sabtu, 13 = Minggu → harga weekend.
        foreach (['2026-12-11', '2026-12-12', '2026-12-13'] as $date) {
            $this->assertSame(15000.0, $product->priceForDate(Carbon::parse($date.' 10:00', 'Asia/Jakarta')));
        }

        // Senin–Kamis → harga normal.
        foreach (['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10'] as $date) {
            $this->assertSame(10000.0, $product->priceForDate(Carbon::parse($date.' 10:00', 'Asia/Jakarta')));
        }

        // Tanpa weekend_price → selalu harga normal.
        $normal = $this->product(['weekend_price' => null]);
        $this->assertSame(10000.0, $normal->priceForDate(Carbon::parse('2026-12-12 10:00', 'Asia/Jakarta')));
    }

    public function test_pos_charges_weekend_price_on_friday_and_lists_effective_price(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00', 'Asia/Jakarta')); // Jumat

        $kopi = $this->product(['name' => 'Kopi Weekend', 'weekend_price' => 15000]);
        $this->actingAs($this->kasir());

        // Listing: harga efektif hari itu + fields transparansi untuk UI.
        $this->getJson('/api/pos/products')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $kopi->id,
                'price' => 15000.0,
                'regular_price' => 10000.0,
                'weekend_price' => 15000.0,
            ]);

        $this->postJson('/api/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $kopi->id, 'quantity' => 2]],
        ])->assertStatus(201);

        $detail = PosTransactionDetail::where('product_id', $kopi->id)->firstOrFail();
        $this->assertEquals(30000.0, (float) $detail->subtotal); // 2 × 15rb (bukan 20rb)
    }

    public function test_pos_charges_regular_price_on_weekday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00:00', 'Asia/Jakarta')); // Rabu

        $kopi = $this->product(['name' => 'Kopi Weekday', 'weekend_price' => 15000]);
        $this->actingAs($this->kasir());

        $this->postJson('/api/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $kopi->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $detail = PosTransactionDetail::where('product_id', $kopi->id)->firstOrFail();
        $this->assertEquals(10000.0, (float) $detail->subtotal); // harga normal
    }

    public function test_online_reservation_addon_uses_checkin_date_price(): void
    {
        $tiket = $this->product([
            'name' => 'Tiket Masuk Weekend',
            'category' => 'tiket_masuk',
            'price' => 5000,
            'weekend_price' => 10000,
            'type' => 'addon',
            'stock' => 50,
        ]);

        // Check-in Jumat terdekat → tiket memakai harga weekend (10rb).
        $friday = Carbon::now('Asia/Jakarta')->next(Carbon::FRIDAY)->toDateString();

        $response = $this->postJson('/api/reservations', [
            'visitor_name' => 'Tamu Weekend',
            'visitor_whatsapp' => '0812'.random_int(1000000, 9999999),
            'check_in_date' => $friday,
            'addons' => [['product_id' => $tiket->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(201)->assertJsonPath('total_price', 10000);

        $reservation = Reservation::latest('id')->firstOrFail();
        $this->assertEquals(10000.0, (float) $reservation->total_price);
        $this->assertDatabaseHas('reservation_addons', [
            'reservation_id' => $reservation->id,
            'product_id' => $tiket->id,
            'price' => 10000.0,
        ]);
    }

    public function test_admin_can_set_weekend_price_with_audit_and_validation(): void
    {
        $product = $this->product();
        $this->actingAs($this->admin());

        $this->putJson('/api/admin/products/'.$product->id, ['weekend_price' => 15000])
            ->assertOk()
            ->assertJsonPath('data.weekend_price', '15000.00');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'weekend_price' => 15000]);

        // Audit before/after mencakup weekend_price.
        $log = ActivityLog::where('event', 'product.updated')->latest('id')->firstOrFail();
        $this->assertSame(15000.0, (float) $log->properties['after']['weekend_price']);

        // Negatif ditolak.
        $this->putJson('/api/admin/products/'.$product->id, ['weekend_price' => -5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('weekend_price');

        // Null → kembali ke harga normal.
        $this->putJson('/api/admin/products/'.$product->id, ['weekend_price' => null])->assertOk();
        $this->assertNull($product->fresh()->weekend_price);
    }
}
