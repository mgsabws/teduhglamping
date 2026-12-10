<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Alert brute-force login (temuan audit F2): peristiwa login gagal (web,
 * 2FA, API, diblokir) dikelompokkan per IP dalam jendela 10 menit — ≥5
 * kegagalan dari IP sama = pola brute-force/credential stuffing → Telegram
 * owner. Dedup 30 menit per IP agar tidak spam tiap run; command tiap
 * 5 menit via scheduler. Deteksi pasif: hanya membaca audit log, tidak
 * mengganggu request produksi.
 */
class AlertBruteForceLogins extends Command
{
    protected $signature = 'security:alert-brute-force';

    protected $description = 'Alert Telegram bila terdeteksi brute-force login (≥5 gagal/10 menit per IP)';

    /** @var list<string> Peristiwa autentikasi gagal yang dipantau. */
    private const FAILED_EVENTS = [
        'auth.login.failed',
        'auth.2fa.failed',
        'auth.api_login.failed',
        'auth.login.blocked',
    ];

    private const WINDOW_MINUTES = 10;

    private const THRESHOLD = 5;

    private const DEDUP_MINUTES = 30;

    public function handle(TelegramBotService $telegram): int
    {
        $since = now()->subMinutes(self::WINDOW_MINUTES);

        $groups = ActivityLog::query()
            ->selectRaw('ip, COUNT(*) AS total')
            ->whereIn('event', self::FAILED_EVENTS)
            ->where('ip', '!=', '')
            ->where('created_at', '>=', $since)
            ->groupBy('ip')
            ->having('total', '>=', self::THRESHOLD)
            ->orderByDesc('total')
            ->get();

        if ($groups->isEmpty()) {
            $this->info('Tidak ada pola brute-force dalam '.self::WINDOW_MINUTES.' menit terakhir.');

            return self::SUCCESS;
        }

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram bot belum dikonfigurasi — alert dilewati (pola tetap tercetak).');
        }

        $alerted = 0;

        foreach ($groups as $group) {
            $ip = (string) $group->ip;
            $total = (int) $group->total;

            // Dedup per IP: satu alert maximal tiap DEDUP_MINUTES meski pola
            // masih terdeteksi pada run berikutnya.
            if (! Cache::add('bruteforce-alert:'.sha1($ip), true, now()->addMinutes(self::DEDUP_MINUTES))) {
                $this->line("IP {$ip}: {$total} kegagalan — alert sudah dikirim, dilewati.");

                continue;
            }

            $this->warn("IP {$ip}: {$total} percobaan login gagal dalam ".self::WINDOW_MINUTES.' menit.');

            if ($telegram->isConfigured()) {
                $ok = $telegram->sendMessage(sprintf(
                    "🚨 <b>Brute-force login terdeteksi</b>\n\nIP: %s\n%d percobaan gagal dalam %d menit terakhir.\n\nPeriksa Dasbor → Aktivitas (event auth.*.failed). Bila bukan staff, IP dapat diblokir via Cloudflare.",
                    e($ip),
                    $total,
                    self::WINDOW_MINUTES
                ));

                if ($ok !== null) {
                    $alerted++;
                }
            }
        }

        $this->info("Pola brute-force: {$groups->count()} IP · alert terkirim: {$alerted}.");

        return self::SUCCESS;
    }
}
