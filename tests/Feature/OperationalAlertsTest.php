<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OperationalAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.chat_id' => '12345',
            'services.fonnte.token' => 'test-fonnte-token',
        ]);
    }

    private function makeReservation(string $status, ?string $checkInDate = null, string $orderCode = 'SIRES-TEST'): Reservation
    {
        $visitor = Visitor::create([
            'name' => 'Tamu Test',
            // Nomor unik per visitor — kolom whatsapp kini UNIQUE di level DB.
            'whatsapp_number' => '0812'.random_int(1000000, 9999999),
        ]);

        return Reservation::create([
            'order_code' => $orderCode,
            'visitor_id' => $visitor->id,
            'check_in_date' => $checkInDate ?? Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 100000,
            'status' => $status,
        ]);
    }

    // ── 1. Alert stok rendah (Telegram) ─────────────────────────────

    public function test_low_stock_alert_is_sent_via_telegram(): void
    {
        Product::create(['name' => 'Kopi Tubruk', 'category' => 'makanan', 'price' => 10000, 'type' => 'pos', 'stock' => 2]);
        Product::create(['name' => 'Air Mineral', 'category' => 'minuman', 'price' => 5000, 'type' => 'pos', 'stock' => 50]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->artisan('products:alert-low-stock')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessage')
            && str_contains($request['text'], 'STOK PRODUK RENDAH')
            && str_contains($request['text'], 'Kopi Tubruk')
            && ! str_contains($request['text'], 'Air Mineral'));
    }

    public function test_low_stock_alert_respects_custom_threshold(): void
    {
        Setting::set('low_stock_threshold', '1');
        Product::create(['name' => 'Gula', 'category' => 'makanan', 'price' => 8000, 'type' => 'pos', 'stock' => 3]);

        Http::fake();

        $this->artisan('products:alert-low-stock')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_low_stock_alert_silent_when_all_stock_healthy(): void
    {
        Product::create(['name' => 'Snack', 'category' => 'makanan', 'price' => 7000, 'type' => 'pos', 'stock' => 20]);

        Http::fake();

        $this->artisan('products:alert-low-stock')->assertSuccessful();

        Http::assertNothingSent();
    }

    // ── 1b. Alert produk kedaluwarsa (Telegram) ─────────────────────

    public function test_expiring_alert_fires_for_near_and_past_expiry(): void
    {
        Product::create(['name' => 'Nasi Bungkus', 'category' => 'makanan', 'price' => 15000, 'type' => 'pos', 'stock' => 5, 'expired_date' => now('Asia/Jakarta')->addDay()->toDateString()]);
        Product::create(['name' => 'Kopi Susu basi', 'category' => 'minuman', 'price' => 12000, 'type' => 'pos', 'stock' => 2, 'expired_date' => now('Asia/Jakarta')->subDay()->toDateString()]);
        Product::create(['name' => 'Keripik Jauh', 'category' => 'makanan', 'price' => 10000, 'type' => 'pos', 'stock' => 9, 'expired_date' => now('Asia/Jakarta')->addDays(10)->toDateString()]);
        Product::create(['name' => 'Tanpa Expired', 'category' => 'makanan', 'price' => 8000, 'type' => 'pos', 'stock' => 9]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->artisan('products:alert-expiring')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['text'], 'PRODUK KEDALUWARSA')
            && str_contains($request['text'], 'Nasi Bungkus')
            && str_contains($request['text'], '1 hari lagi')
            && str_contains($request['text'], 'Kopi Susu basi')
            && str_contains($request['text'], 'KEDALUWARSA')
            && ! str_contains($request['text'], 'Keripik Jauh')
            && ! str_contains($request['text'], 'Tanpa Expired'));
    }

    public function test_expiring_alert_silent_when_nothing_close(): void
    {
        Product::create(['name' => 'Aman', 'category' => 'makanan', 'price' => 9000, 'type' => 'pos', 'stock' => 9, 'expired_date' => now('Asia/Jakarta')->addDays(30)->toDateString()]);

        Http::fake();

        $this->artisan('products:alert-expiring')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_expiring_alert_honors_custom_days_window(): void
    {
        Product::create(['name' => 'Menuju Batas', 'category' => 'makanan', 'price' => 9000, 'type' => 'pos', 'stock' => 9, 'expired_date' => now('Asia/Jakarta')->addDays(5)->toDateString()]);

        Http::fake();

        $this->artisan('products:alert-expiring', ['--days' => '7'])->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['text'], 'Menuju Batas'));
    }

    // ── 2. Rekap harian (Telegram) ──────────────────────────────────

    public function test_daily_product_alert_merges_low_stock_and_expiry_into_one_message(): void
    {
        Product::create(['name' => 'Kopi Gabung', 'category' => 'makanan', 'price' => 10000, 'type' => 'pos', 'stock' => 2]);
        Product::create([
            'name' => 'Kue Gabung',
            'category' => 'makanan',
            'price' => 15000,
            'type' => 'pos',
            'stock' => 10,
            'expired_date' => now('Asia/Jakarta')->addDay()->toDateString(),
        ]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->artisan('products:alert-daily')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessage')
            && str_contains($request['text'], 'STOK PRODUK RENDAH')
            && str_contains($request['text'], 'Kopi Gabung')
            && str_contains($request['text'], 'KEDALUWARSA')
            && str_contains($request['text'], 'Kue Gabung'));
    }

    public function test_daily_summary_aggregates_online_and_pos_revenue(): void
    {
        $cashier = User::create([
            'name' => 'Kasir Test',
            'email' => 'kasir-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);

        $reservation = $this->makeReservation('paid');
        Payment::create([
            'reservation_id' => $reservation->id,
            'proof_image' => 'reservations/proofs/x/bukti.png',
            'status' => 'verified',
            'verified_at' => now(),
        ]);
        DB::table('pos_transactions')->insert([
            'user_id' => $cashier->id,
            'total_amount' => 50000,
            'payment_method' => 'cash',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->artisan('reports:send-daily-summary')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['text'], 'REKAP HARIAN')
            && str_contains($request['text'], 'Rp 150.000')
            && str_contains($request['text'], 'cash')
            && str_contains($request['text'], 'BULAN INI')
            && str_contains($request['text'], 'Total bulan ini: Rp 150.000')
            && str_contains($request['text'], 'KESELURUHAN')
            && str_contains($request['text'], 'Total: Rp 150.000'));
    }

    public function test_daily_summary_includes_channels_cashier_and_product_counts(): void
    {
        $cashier = User::create([
            'name' => 'Kasir Lengkap',
            'email' => 'kasir-lengkap-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR_MAKANAN,
        ]);

        $reservation = $this->makeReservation('paid', null, 'SIRES-LENGKAP');
        Payment::create([
            'reservation_id' => $reservation->id,
            'method' => 'qris',
            'provider' => 'midtrans',
            'status' => 'verified',
            'verified_at' => now(),
        ]);
        DB::table('pos_transactions')->insert([
            'user_id' => $cashier->id,
            'total_amount' => 25000,
            'payment_method' => 'qris',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Product::create(['name' => 'Stok Tipis', 'category' => 'makanan', 'price' => 10000, 'type' => 'pos', 'stock' => 2]);
        Product::create([
            'name' => 'Segera Expired',
            'category' => 'minuman',
            'price' => 5000,
            'type' => 'pos',
            'stock' => 10,
            'expired_date' => now('Asia/Jakarta')->addDay()->toDateString(),
        ]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->artisan('reports:send-daily-summary')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['text'], 'PENDAPATAN ONLINE')
            && str_contains($request['text'], 'Midtrans (otomatis)')
            && str_contains($request['text'], 'PER KASIR')
            && str_contains($request['text'], 'Kasir Lengkap')
            && str_contains($request['text'], 'Kasir F&B')
            && str_contains($request['text'], 'PRODUK: 2 item')
            && str_contains($request['text'], 'makanan 1')
            && str_contains($request['text'], 'Stok ≤')
            && str_contains($request['text'], 'Expired ≤ 3 hari'));
    }

    // ── 3. Reminder check-in H-1 (WhatsApp/Fonnte) ──────────────────

    public function test_checkin_reminder_sent_once_for_tomorrow_paid_reservations(): void
    {
        $tomorrow = Carbon::tomorrow('Asia/Jakarta')->toDateString();
        $eligible = $this->makeReservation('paid', $tomorrow, 'SIRES-BESOK');
        $later = $this->makeReservation('paid', Carbon::today('Asia/Jakarta')->addDays(2)->toDateString(), 'SIRES-LAINHARI');
        $wrongStatus = $this->makeReservation('pending', $tomorrow, 'SIRES-PENDING');

        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $this->artisan('reservations:send-checkin-reminders')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['target'] === '62'.substr($eligible->visitor->whatsapp_number, 1)
            && str_contains($request['message'], 'SIRES-BESOK'));

        $this->assertNotNull($eligible->fresh()->reminder_sent_at);
        $this->assertNull($later->fresh()->reminder_sent_at);
        $this->assertNull($wrongStatus->fresh()->reminder_sent_at);
    }

    public function test_checkin_reminder_is_not_sent_twice(): void
    {
        $this->makeReservation('confirmed', Carbon::tomorrow('Asia/Jakarta')->toDateString(), 'SIRES-ONCE');

        Http::fake(['*' => Http::response(['status' => true], 200)]);

        $this->artisan('reservations:send-checkin-reminders')->assertSuccessful();
        $this->artisan('reservations:send-checkin-reminders')->assertSuccessful();

        Http::assertSentCount(1);
    }

    public function test_checkin_reminder_failure_does_not_block_other_reservations(): void
    {
        $first = $this->makeReservation('paid', Carbon::tomorrow('Asia/Jakarta')->toDateString(), 'SIRES-GAGAL');
        $second = $this->makeReservation('paid', Carbon::tomorrow('Asia/Jakarta')->toDateString(), 'SIRES-SUKSES');

        Http::fake(function ($request) {
            // Gagal hanya untuk target reservasi pertama.
            if (str_contains($request['message'] ?? '', 'SIRES-GAGAL')) {
                return Http::response(['status' => false], 400);
            }

            return Http::response(['status' => true], 200);
        });

        $this->artisan('reservations:send-checkin-reminders')->assertSuccessful();

        // Http::fake mencatat SEMUA permintaan (termasuk yang gagal) — 2 record,
        // tapi hanya SIRES-SUKSES yang sukses & menandai reminder_sent_at.
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request['message'], 'SIRES-SUKSES'));
        $this->assertNull($first->fresh()->reminder_sent_at);
        $this->assertNotNull($second->fresh()->reminder_sent_at);
    }

    // ── 4. Peringatan antrean verifikasi (Telegram) ─────────────────

    public function test_pending_verification_alert_fires_in_20_to_21_hour_window(): void
    {
        $stale = $this->makeReservation('waiting_verification', null, 'SIRES-STALE');
        $fresh = $this->makeReservation('waiting_verification', null, 'SIRES-FRESH');
        $ancient = $this->makeReservation('waiting_verification', null, 'SIRES-TUA');

        DB::table('reservations')->where('id', $stale->id)->update(['updated_at' => now()->subHours(20)->subMinutes(30)]);
        DB::table('reservations')->where('id', $fresh->id)->update(['updated_at' => now()->subHours(10)]);
        DB::table('reservations')->where('id', $ancient->id)->update(['updated_at' => now()->subHours(30)]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->artisan('reservations:alert-pending-verification')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['text'], 'PERINGATAN VERIFIKASI')
            && str_contains($request['text'], 'SIRES-STALE')
            && ! str_contains($request['text'], 'SIRES-FRESH')
            && ! str_contains($request['text'], 'SIRES-TUA'));
    }

    public function test_pending_verification_alert_silent_when_queue_healthy(): void
    {
        $this->makeReservation('waiting_verification', null, 'SIRES-OK');
        DB::table('reservations')->update(['updated_at' => now()->subHours(2)]);

        Http::fake();

        $this->artisan('reservations:alert-pending-verification')->assertSuccessful();

        Http::assertNothingSent();
    }
}
