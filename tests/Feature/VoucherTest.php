<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ChatbotService;
use App\Services\ReservationCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use ReflectionMethod;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Voucher',
            'email' => 'admin-voucher-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Voucher',
            'email' => 'kasir-voucher-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function tiketProduct(): Product
    {
        return Product::create([
            'name' => 'Tiket Voucher '.uniqid(),
            'category' => 'tiket_masuk',
            'price' => 10000,
            'type' => 'addon',
            'stock' => 100,
        ]);
    }

    private function makeVoucher(array $overrides = []): Voucher
    {
        return Voucher::create(array_merge([
            'code' => 'V'.strtoupper(bin2hex(random_bytes(3))),
            'type' => 'flat',
            'value' => 5000,
            'starts_at' => now('Asia/Jakarta')->subDay()->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(30)->toDateString(),
            'is_active' => true,
        ], $overrides));
    }

    private function bookWithVoucher(Product $tiket, ?string $code)
    {
        return $this->postJson('/api/reservations', [
            'visitor_name' => 'Tamu Voucher',
            'visitor_whatsapp' => '0812'.random_int(1000000, 9999999),
            'check_in_date' => Carbon::now('Asia/Jakarta')->addDay()->toDateString(),
            'addons' => [['product_id' => $tiket->id, 'quantity' => 1]],
            'voucher_code' => $code,
        ]);
    }

    public function test_flat_voucher_discounts_total_and_increments_usage(): void
    {
        $tiket = $this->tiketProduct();
        $voucher = $this->makeVoucher(['code' => 'TEDUH5K', 'value' => 5000]);

        // Kode huruf kecil → dinormalisasi server (uppercase, case-insensitive).
        $this->bookWithVoucher($tiket, 'teduh5k')
            ->assertStatus(201)
            ->assertJsonPath('total_price', 5000)
            ->assertJsonPath('discount', 5000)
            ->assertJsonPath('voucher_code', 'TEDUH5K');

        $reservation = Reservation::latest('id')->firstOrFail();
        $this->assertSame($voucher->id, $reservation->voucher_id);
        $this->assertEquals(5000.0, (float) $reservation->discount_amount);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_percent_voucher_respects_cap_and_never_exceeds_total(): void
    {
        $tiket = $this->tiketProduct();

        // 10% dari 10rb = 1rb (di bawah cap 2rb) → total 9rb.
        $this->makeVoucher(['code' => 'PERSEN10', 'type' => 'percent', 'value' => 10, 'max_discount' => 2000]);
        $this->bookWithVoucher($tiket, 'persen10')
            ->assertStatus(201)
            ->assertJsonPath('total_price', 9000)
            ->assertJsonPath('discount', 1000);

        // 50% dari 10rb = 5rb DI-CAP 2rb → total 8rb.
        $this->makeVoucher(['code' => 'CAP50', 'type' => 'percent', 'value' => 50, 'max_discount' => 2000]);
        $this->bookWithVoucher($tiket, 'CAP50')
            ->assertStatus(201)
            ->assertJsonPath('total_price', 8000);

        // Flat melebihi total → bayar Rp 0, diskon = total (tidak negatif).
        $this->makeVoucher(['code' => 'GRATIS', 'value' => 50000]);
        $this->bookWithVoucher($tiket, 'GRATIS')
            ->assertStatus(201)
            ->assertJsonPath('total_price', 0)
            ->assertJsonPath('discount', 10000);
    }

    public function test_invalid_expired_inactive_quota_and_min_purchase_rejected(): void
    {
        // Test ini memanggil endpoint pemesanan >3×/menit — throttle anti-spam
        // (bukan yang diuji) dilepas agar setiap kasus voucher tercapai.
        $this->withoutMiddleware(ThrottleRequests::class);

        $tiket = $this->tiketProduct();

        // Kode tak dikenal.
        $this->bookWithVoucher($tiket, 'TIDAKADA')->assertStatus(409)->assertJsonPath('success', false);

        // Nonaktif.
        $this->makeVoucher(['code' => 'OFF', 'is_active' => false]);
        $this->bookWithVoucher($tiket, 'OFF')->assertStatus(409);

        // Kedaluwarsa (ends_at kemarin).
        $this->makeVoucher(['code' => 'LAMA', 'ends_at' => now('Asia/Jakarta')->subDay()->toDateString()]);
        $this->bookWithVoucher($tiket, 'LAMA')->assertStatus(409);

        // Kuota habis (limit 1, sudah terpakai 1 — used_count dikelola server,
        // bukan fillable; set langsung seperti hasil increment()).
        $habis = $this->makeVoucher(['code' => 'HABIS', 'usage_limit' => 1]);
        $habis->used_count = 1;
        $habis->save();
        $this->bookWithVoucher($tiket, 'HABIS')->assertStatus(409);

        // Minimum transaksi tidak tercapai (total 10rb < min 50rb).
        $this->makeVoucher(['code' => 'MIN50', 'min_purchase' => 50000]);
        $this->bookWithVoucher($tiket, 'MIN50')->assertStatus(409);

        // Semua ditolak → tidak ada reservasi yang dibuat.
        $this->assertSame(0, Reservation::query()->count());
    }

    public function test_admin_crud_toggle_and_audit(): void
    {
        $this->actingAs($this->admin());

        // Buat — kode huruf kecil dinormalisasi jadi kapital.
        $this->post('/admin/vouchers', [
            'code' => 'teduh10',
            'type' => 'flat',
            'value' => 10000,
            'starts_at' => now('Asia/Jakarta')->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
            'usage_limit' => 5,
        ])->assertRedirect(route('admin.vouchers.index'));

        $voucher = Voucher::firstOrFail();
        $this->assertSame('TEDUH10', $voucher->code);
        $this->assertTrue($voucher->is_active);
        $this->assertSame(1, ActivityLog::where('event', 'voucher.created')->count());

        // Kode duplikat ditolak.
        $this->post('/admin/vouchers', [
            'code' => 'teduh10',
            'type' => 'flat',
            'value' => 5000,
            'starts_at' => now('Asia/Jakarta')->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
        ])->assertSessionHasErrors('code');

        // Validasi: tanggal akhir < mulai & persen > 100 ditolak.
        $this->post('/admin/vouchers', [
            'code' => 'RUSAK',
            'type' => 'percent',
            'value' => 150,
            'starts_at' => now('Asia/Jakarta')->toDateString(),
            'ends_at' => now('Asia/Jakarta')->subDay()->toDateString(),
        ])->assertSessionHasErrors(['value', 'ends_at']);

        // Edit nilai.
        $this->put('/admin/vouchers/'.$voucher->id, [
            'code' => 'TEDUH10',
            'type' => 'flat',
            'value' => 15000,
            'starts_at' => now('Asia/Jakarta')->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
        ])->assertRedirect();
        $this->assertEquals(15000.0, (float) $voucher->fresh()->value);
        $this->assertSame(1, ActivityLog::where('event', 'voucher.updated')->count());

        // Toggle nonaktif → aktifkan lagi.
        $this->patch('/admin/vouchers/'.$voucher->id.'/status')->assertRedirect();
        $this->assertFalse($voucher->fresh()->is_active);
        $this->assertSame(1, ActivityLog::where('event', 'voucher.deactivated')->count());
        $this->patch('/admin/vouchers/'.$voucher->id.'/status')->assertRedirect();
        $this->assertTrue($voucher->fresh()->is_active);

        // Hapus.
        $this->delete('/admin/vouchers/'.$voucher->id)->assertRedirect();
        $this->assertSame(0, Voucher::query()->count());
        $this->assertSame(1, ActivityLog::where('event', 'voucher.deleted')->count());

        // Halaman render + kasir ditolak.
        $this->get('/admin/vouchers')->assertOk()->assertSee('Voucher Promo');
        $this->actingAs($this->kasir());
        $this->get('/admin/vouchers')->assertRedirect();
        $this->post('/admin/vouchers', ['code' => 'JANJI', 'type' => 'flat', 'value' => 1, 'starts_at' => now()->toDateString(), 'ends_at' => now()->toDateString()])->assertRedirect();
    }

    public function test_code_auto_generated_when_left_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/vouchers', [
            'type' => 'flat',
            'value' => 10000,
            'starts_at' => now('Asia/Jakarta')->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
        ])->assertRedirect();

        $voucher = Voucher::firstOrFail();
        // 8 karakter alfabet tanpa karakter ambigu (tanpa I/O/0/1).
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $voucher->code);
    }

    public function test_update_without_code_keeps_existing_code(): void
    {
        $voucher = $this->makeVoucher(['code' => 'AWAL1234']);
        $this->actingAs($this->admin());

        $this->put('/admin/vouchers/'.$voucher->id, [
            'type' => 'flat',
            'value' => 12000,
            'starts_at' => now('Asia/Jakarta')->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
        ])->assertRedirect();

        $this->assertSame('AWAL1234', $voucher->fresh()->code);
        $this->assertEquals(12000.0, (float) $voucher->fresh()->value);
    }

    public function test_deleting_voucher_keeps_reservation_discount_trace(): void
    {
        $tiket = $this->tiketProduct();
        $voucher = $this->makeVoucher(['code' => 'JEJAK', 'value' => 3000]);

        $this->bookWithVoucher($tiket, 'JEJAK')->assertStatus(201);
        $reservation = Reservation::latest('id')->firstOrFail();

        $voucher->delete();

        $reservation->refresh();
        $this->assertNull($reservation->voucher_id); // nullOnDelete
        $this->assertEquals(3000.0, (float) $reservation->discount_amount); // jejak diskon tetap
        $this->assertEquals(7000.0, (float) $reservation->total_price);
    }

    public function test_cancelling_reservation_releases_voucher_quota(): void
    {
        $tiket = $this->tiketProduct();
        $voucher = $this->makeVoucher(['code' => 'KUOTA', 'usage_limit' => 1]);

        $this->bookWithVoucher($tiket, 'KUOTA')->assertStatus(201);
        $reservation = Reservation::latest('id')->firstOrFail();
        $this->assertSame(1, $voucher->fresh()->used_count);

        // Batal (admin/guest/expiry lewat service yang sama) → kuota dilepas.
        app(ReservationCancellationService::class)->cancel($reservation);
        $this->assertSame(0, $voucher->fresh()->used_count);

        // Kuota bebas → guest lain masih bisa memakai voucher yang sama.
        $this->bookWithVoucher($tiket, 'KUOTA')->assertStatus(201);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_chatbot_hides_voucher_when_quota_is_exhausted(): void
    {
        $this->makeVoucher(['code' => 'MASIHADA', 'usage_limit' => 2]);
        $habis = $this->makeVoucher(['code' => 'KUOTAHABIS', 'usage_limit' => 1]);
        $habis->used_count = 1;
        $habis->save();

        $service = app(ChatbotService::class);
        $context = (new ReflectionMethod($service, 'businessContext'))->invoke($service);

        $this->assertStringContainsString('MASIHADA', $context);
        $this->assertStringNotContainsString('KUOTAHABIS', $context);
    }

    public function test_public_home_shows_promo_only_while_quota_available(): void
    {
        $voucher = $this->makeVoucher(['code' => 'BANNERAKTIF', 'usage_limit' => 2]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Promo tersedia')
            ->assertSee('BANNERAKTIF')
            ->assertSee('Salin teks promo');

        $voucher->used_count = 2;
        $voucher->save();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Promo tersedia')
            ->assertDontSee('BANNERAKTIF');
    }

    public function test_validity_window_is_inclusive_calendar_day(): void
    {
        $tiket = $this->tiketProduct();
        $checkIn = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        // ends_at tepat hari check-in → MASIH berlaku (batas hari kalender,
        // bukan instant UTC — dulu bergeser 7 jam untuk tamu WIB).
        $this->makeVoucher(['code' => 'BATAS', 'starts_at' => $checkIn, 'ends_at' => $checkIn]);
        $this->bookWithVoucher($tiket, 'BATAS')->assertStatus(201);

        // starts_at besok → belum berlaku.
        $this->makeVoucher(['code' => 'BESOK', 'starts_at' => Carbon::now('Asia/Jakarta')->addDays(2)->toDateString(), 'ends_at' => Carbon::now('Asia/Jakarta')->addDays(9)->toDateString()]);
        $this->bookWithVoucher($tiket, 'BESOK')->assertStatus(409);
    }
}
