<?php

namespace Tests\Feature;

use App\Services\ScheduleFailureNotifier;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ScheduleFailureAlertTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.chat_id' => '12345',
        ]);
    }

    public function test_failure_sends_telegram_alert_once_per_hour_per_command(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $notifier = app(ScheduleFailureNotifier::class);

        $notifier->notify(['/usr/local/bin/php', 'artisan', 'reservations:auto-checkout']);

        Http::assertSent(fn ($request) => str_contains((string) $request['text'], 'TUGAS TERJADWAL GAGAL')
            && str_contains((string) $request['text'], 'auto-checkout'));
        Http::assertSentCount(1);

        // Command sama gagal lagi dalam 1 jam → dedup (tanpa spam owner).
        $notifier->notify(['/usr/local/bin/php', 'artisan', 'reservations:auto-checkout']);
        Http::assertSentCount(1);

        // Command berbeda → alert baru.
        $notifier->notify(['php', 'artisan', 'reports:send-daily-summary']);
        Http::assertSentCount(2);
    }

    public function test_scheduled_task_failed_event_triggers_alert(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        // EventMutex adalah interface (CacheEventMutex konkret butuh Cache
        // manager) — Event hanya menyimpannya, jadi mock cukup.
        $task = new Event(\Mockery::mock(EventMutex::class), 'reservations:auto-checkout');
        event(new ScheduledTaskFailed($task, new RuntimeException('SQLSTATE 1265 Data truncated')));

        Http::assertSent(fn ($request) => str_contains((string) $request['text'], 'auto-checkout'));
    }

    public function test_alert_silent_when_telegram_not_configured(): void
    {
        config(['services.telegram.bot_token' => '', 'services.telegram.chat_id' => '']);
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        app(ScheduleFailureNotifier::class)->notify(['php', 'artisan', 'reservations:auto-checkout']);

        Http::assertNothingSent();
    }
}
