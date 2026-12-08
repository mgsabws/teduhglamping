<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;

/**
 * Drill restore backup (keputusan owner: keandalan) — verifikasi integritas
 * dump terbaru (gzip terbaca penuh, berisi CREATE TABLE + tabel kunci) lalu
 * lapor ke Telegram owner. Dump yang tidak terbaca = backup percuma;
 * lebih baik diketahui sekarang daripada saat bencana.
 */
class BackupRestoreDrill extends Command
{
    protected $signature = 'backups:drill';

    protected $description = 'Verifikasi integritas dump backup terbaru + lapor owner (drill restore)';

    public function handle(TelegramBotService $telegram): int
    {
        $dir = (string) config('app.backup_directory');
        $files = glob($dir.'/*.sql.gz') ?: [];

        if ($files === []) {
            $this->error('Tidak ada file backup (.sql.gz).');

            return self::FAILURE;
        }

        usort($files, fn (string $a, string $b): int => (int) (filemtime($b) <=> filemtime($a)));
        $latest = $files[0];
        $name = basename($latest);
        $ageHours = (int) ((time() - filemtime($latest)) / 3600);

        // Integritas gzip: baca SELURUH isi terdecompress (dump project ini
        // kecil — aman di memori; dump korup berhenti di tengah stream).
        $handle = gzopen($latest, 'rb');

        if ($handle === false) {
            $this->error("Dump tidak terbaca (gzip): {$name}");

            return self::FAILURE;
        }

        $content = '';

        while (! gzeof($handle)) {
            $chunk = gzread($handle, 65536);

            if ($chunk === false) {
                gzclose($handle);
                $this->error("Dump korup di tengah stream: {$name}");

                return self::FAILURE;
            }

            $content .= $chunk;
        }

        gzclose($handle);

        $tables = substr_count($content, 'CREATE TABLE');
        $hasKeyTables = str_contains($content, '`reservations`') && str_contains($content, '`products`');

        if ($tables >= 20 && $hasKeyTables) {
            $this->info("✅ Dump utuh: {$name} — {$tables} tabel, tabel kunci ada, umur {$ageHours} jam.");

            if ($telegram->isConfigured()) {
                $telegram->sendMessage(sprintf(
                    "🛡️ <b>Drill restore backup — OK</b>\n📦 %s\n📋 %d tabel (reservations & products hadir)\n🕒 Umur: %d jam\n✅ Dump terbaca & lengkap — siap di-restore bila dibutuhkan.",
                    e($name),
                    $tables,
                    $ageHours,
                ));
            }

            return self::SUCCESS;
        }

        $this->error("❌ Dump mencurigakan: {$name} — {$tables} tabel, tabel kunci: ".($hasKeyTables ? 'ya' : 'tidak').'.');

        return self::FAILURE; // terjadwal → ScheduleFailureNotifier alert owner
    }
}
