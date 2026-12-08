<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Backup offsite — dump MySQL harian (container `backup`, ~02:00–03:00 WIB)
 * HIDUP DI HOST YANG SAMA dengan database. Kalau VPS hilang/mati total,
 * backup ikut hilang. Command ini mengirim file dump terbaru ke Telegram
 * owner sebagai arsip eksternal (bot limit 50 MB — dump project ini << itu).
 */
class BackupOffsite extends Command
{
    protected $signature = 'backups:offsite';

    protected $description = 'Kirim dump backup MySQL terbaru ke Telegram owner (arsip offsite)';

    public function handle(TelegramBotService $telegram): int
    {
        $dir = (string) config('app.backup_directory');

        if (! is_dir($dir)) {
            $this->error("Folder backup tidak ditemukan: {$dir}");

            return self::FAILURE;
        }

        $files = glob($dir.'/*.sql.gz') ?: [];

        if ($files === []) {
            $this->error('Tidak ada file backup (.sql.gz) — container backup belum pernah dump?');

            return self::FAILURE;
        }

        // File terbaru berdasarkan mtime (loop backup jalan ~19:00 UTC).
        usort($files, fn (string $a, string $b): int => (int) (filemtime($b) <=> filemtime($a)));
        $latest = $files[0];
        $name = basename($latest);
        $sizeMb = filesize($latest) / 1048576;

        if (! $telegram->isConfigured()) {
            $this->error('Telegram bot belum dikonfigurasi (TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID).');

            return self::FAILURE;
        }

        $bytes = file_get_contents($latest);

        if ($bytes === false) {
            $this->error("Gagal membaca file backup: {$name}");

            return self::FAILURE;
        }

        $date = Carbon::createFromTimestamp((int) filemtime($latest), 'Asia/Jakarta');
        $caption = sprintf(
            "🗄️ <b>Backup offsite SIRESTEDUH</b>\n📦 %s\n🕒 %s WIB\n📏 %s MB\n🔁 Retensi 7 hari di server — arsip ini disimpan di Telegram owner.",
            e($name),
            $date->format('d/m/Y H:i'),
            number_format($sizeMb, 2, ',', '.')
        );

        $result = $telegram->sendDocument($bytes, $name, $caption);

        if ($result === null) {
            $this->error("Gagal kirim backup ke Telegram: {$name}");

            return self::FAILURE;
        }

        $this->info('Backup terkirim ke Telegram owner: '.$name.' ('.number_format($sizeMb, 2, ',', '.').' MB).');

        return self::SUCCESS;
    }
}
