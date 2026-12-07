<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.chat_id' => '12345',
            'services.telegram.webhook_secret' => 'test-secret',
        ]);
    }

    private function sendCommand(string $text, int $chatId = 12345)
    {
        return $this->postJson('/api/telegram/webhook', [
            'message' => [
                'message_id' => 7,
                'chat' => ['id' => $chatId],
                'text' => $text,
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret']);
    }

    public function test_laporan_command_sends_daily_summary(): void
    {
        $visitor = Visitor::create(['name' => 'Tamu Command', 'whatsapp_number' => '081200000030']);
        Reservation::create([
            'order_code' => 'SIRES-CMD1',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 75000,
            'status' => 'paid',
        ]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/laporan')->assertOk();

        Http::assertSent(fn ($request) => str_contains($request['text'], 'REKAP HARIAN')
            && str_contains($request['text'], 'Reservasi online dibuat hari ini: 1'));
    }

    public function test_stok_command_lists_low_stock_and_healthy_state(): void
    {
        Product::create(['name' => 'Kopi Hampir Habis', 'category' => 'makanan', 'price' => 10000, 'type' => 'pos', 'stock' => 1]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/stok')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'STOK PRODUK RENDAH')
            && str_contains($request['text'], 'Kopi Hampir Habis'));

        Product::query()->update(['stock' => 99]);

        $this->sendCommand('/stok')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'STOK SEHAT'));
    }

    public function test_antrean_command_lists_waiting_verifications(): void
    {
        $visitor = Visitor::create(['name' => 'Tamu Antrean', 'whatsapp_number' => '081200000031']);
        $reservation = Reservation::create([
            'order_code' => 'SIRES-CMD2',
            'visitor_id' => $visitor->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_price' => 50000,
            'status' => 'waiting_verification',
        ]);
        DB::table('reservations')
            ->where('id', $reservation->id)
            ->update(['updated_at' => now()->subHours(3)]);

        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/antrean')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'ANTREAN VERIFIKASI PEMBAYARAN')
            && str_contains($request['text'], 'SIRES-CMD2'));
    }

    public function test_antrean_command_reports_clean_queue(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/antrean')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'ANTREAN VERIFIKASI BERSIH'));
    }

    public function test_help_and_unknown_commands(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/bantuan')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'PERINTAH TEDUH BOT')
            && str_contains($request['text'], '/laporan'));

        $this->sendCommand('/tidakada')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'tidak dikenali'));
    }

    public function test_command_with_bot_username_suffix_is_supported(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/bantuan@simateduh_bot')->assertOk();
        Http::assertSent(fn ($request) => str_contains($request['text'], 'PERINTAH TEDUH BOT'));
    }

    public function test_command_from_unauthorized_chat_is_ignored(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('/laporan', 99999)->assertOk();

        Http::assertNothingSent();
    }

    public function test_plain_message_is_ignored(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->sendCommand('halo bot, apa kabar?')->assertOk();

        Http::assertNothingSent();
    }

    public function test_invalid_secret_is_rejected(): void
    {
        $this->postJson('/api/telegram/webhook', [
            'message' => ['chat' => ['id' => 12345], 'text' => '/laporan'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'salah'])->assertForbidden();
    }
}
