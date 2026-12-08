<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Alert Telegram saat TUGAS TERJADWAL gagal — kasus bug ENUM auto-checkout
 * yang gagal tiap jam tanpa ada yang tahu sampai log ditelaah manual.
 * Deduplikasi: satu alert per command per jam (gagal berulang tidak spam
 * chat owner). Diam saat Telegram belum konfigurasi (dev/test tanpa token).
 */
class ScheduleFailureNotifier
{
    public function __construct(private readonly TelegramBotService $telegram) {}

    /**
     * @param  string|array  $command  command dari event terjadwal (bentuk string
     *                                 atau array ['php', 'artisan', ...])
     */
    public function notify(string|array $command): void
    {
        $line = Str::limit(is_array($command) ? implode(' ', $command) : $command, 180, '');

        if (! $this->telegram->isConfigured()) {
            return;
        }

        $key = 'alert:schedule-failed:'.sha1($line);
        if (Cache::has($key)) {
            return;
        }
        Cache::put($key, true, now()->addHour());

        $this->telegram->sendMessage(
            "⚠️ <b>TUGAS TERJADWAL GAGAL</b>\n".
            'Command: <code>'.e($line).'</code>'.
            "\nWaktu: ".now('Asia/Jakarta')->format('d/m/Y H:i').' WIB'.
            "\n\nPeriksa log aplikasi (Admin → Log Aplikasi / Aktivitas)."
        );
    }
}
