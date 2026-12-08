<?php

namespace Tests\Feature;

use App\Services\ProductionErrorNotifier;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductionErrorNotifierTest extends TestCase
{
    public function test_exception_alerts_telegram_once_per_signature_per_10min(): void
    {
        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.chat_id' => '123456']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200)]);

        $notifier = app(ProductionErrorNotifier::class);

        $notifier->notify(new \RuntimeException('Connection refused at 127.0.0.1'));
        $notifier->notify(new \RuntimeException('Connection refused at 127.0.0.1')); // signature sama → dedup
        $notifier->notify(new \RuntimeException('Different error entirely'));

        Http::assertSentCount(2);
    }

    public function test_no_send_when_telegram_unconfigured(): void
    {
        config(['services.telegram.bot_token' => '']);
        Http::fake();

        app(ProductionErrorNotifier::class)->notify(new \RuntimeException('x'));

        Http::assertNothingSent();
    }
}
