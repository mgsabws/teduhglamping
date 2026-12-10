<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BruteForceAlertTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTelegram(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '123456',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
        ]);
    }

    private function failedLogin(string $ip, string $event = 'auth.login.failed'): void
    {
        ActivityLog::create([
            'event' => $event,
            'description' => 'Login gagal: uji brute-force.',
            'ip' => $ip,
            'method' => 'POST',
            'path' => '/login',
            'user_agent' => 'hydra-drill',
        ]);
    }

    public function test_alert_sent_at_threshold_and_deduped_per_ip(): void
    {
        $this->fakeTelegram();

        // IP pelapor: 5 kegagalan (= threshold, alert). IP lain: 4 (di bawah).
        foreach (range(1, 5) as $_) {
            $this->failedLogin('203.0.113.7');
        }
        foreach (range(1, 4) as $_) {
            $this->failedLogin('198.51.100.4');
        }

        $this->artisan('security:alert-brute-force')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => str_contains((string) $request['text'], '203.0.113.7'));

        // Run kedua: pola masih ada, tapi dedup 30 menit → tidak kirim ulang.
        $this->artisan('security:alert-brute-force')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_no_alert_below_threshold(): void
    {
        $this->fakeTelegram();

        foreach (range(1, 4) as $_) {
            $this->failedLogin('203.0.113.9');
        }

        $this->artisan('security:alert-brute-force')->assertSuccessful();

        Http::assertSentCount(0);
    }

    public function test_other_failed_event_types_counted(): void
    {
        $this->fakeTelegram();

        // Campuran event gagal (web/2FA/API) dari IP sama total ≥5.
        $this->failedLogin('203.0.113.11', 'auth.login.failed');
        $this->failedLogin('203.0.113.11', 'auth.login.failed');
        $this->failedLogin('203.0.113.11', 'auth.2fa.failed');
        $this->failedLogin('203.0.113.11', 'auth.api_login.failed');
        $this->failedLogin('203.0.113.11', 'auth.login.blocked');

        $this->artisan('security:alert-brute-force')->assertSuccessful();

        Http::assertSentCount(1);
    }

    public function test_unconfigured_telegram_skips_gracefully(): void
    {
        config([
            'services.telegram.bot_token' => '',
            'services.telegram.chat_id' => '',
        ]);

        Http::fake();

        foreach (range(1, 6) as $_) {
            $this->failedLogin('203.0.113.13');
        }

        // Gateway belum konfigurasi → command tetap sukses (warn), tanpa HTTP.
        $this->artisan('security:alert-brute-force')->assertSuccessful();

        Http::assertSentCount(0);
    }
}
