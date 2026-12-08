<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Alert exception produksi ke Telegram owner (dengan dedup) — error web/API
 * 500 dulu hanya diam di log; owner kini diberi tahu segera. Dedup: satu
 * alert per 10 menit per signature exception (kelas + baris pesan pertama),
 * jadi banjir error yang sama tidak jadi spam.
 */
class ProductionErrorNotifier
{
    public function __construct(private readonly TelegramBotService $telegram) {}

    public function notify(Throwable $e): void
    {
        if (! $this->telegram->isConfigured()) {
            return;
        }

        $signature = $e::class.':'.substr(str_replace("\n", ' ', $e->getMessage()), 0, 120);
        $key = 'prod-error-alert-'.sha1($signature);

        // Cache::add atomik — alert pertama dalam 10 menit yang menang.
        if (! Cache::add($key, 1, 600)) {
            return;
        }

        $request = request();
        $trace = implode("\n", array_slice(array_filter(explode("\n", $e->getTraceAsString())), 0, 3));

        $this->telegram->sendMessage(sprintf(
            "🚨 <b>Error produksi</b>\n%s\n\n📍 %s %s\n🕒 %s WIB\n\n<pre>%s</pre>",
            e($e::class.': '.substr($e->getMessage(), 0, 300)),
            e($request?->method() ?? 'CLI'),
            e($request?->path() ?? 'console'),
            now('Asia/Jakarta')->format('d/m/Y H:i:s'),
            e($trace),
        ));
    }
}
