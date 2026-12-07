<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class AlertPendingVerification extends Command
{
    /**
     * Umur minimum (jam) reservasi waiting_verification sebelum diingatkan.
     * Auto-cancel (reservations:expire-pending --waiting-hours) terjadi pada 24 jam;
     * alert menyala pada jendela 20–21 jam sehingga tiap reservasi diperingatkan
     * tepat sekali saat command dijadwalkan per jam.
     *
     * @var int
     */
    private const ALERT_AFTER_HOURS = 20;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:alert-pending-verification';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingatkan admin (Telegram) tentang bukti transfer yang menunggu verifikasi > 20 jam (slot akan auto-cancel dalam ~4 jam)';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        $windowFrom = now()->subHours(self::ALERT_AFTER_HOURS + 1);
        $windowTo = now()->subHours(self::ALERT_AFTER_HOURS);

        $stale = Reservation::query()
            ->with('visitor')
            ->where('status', 'waiting_verification')
            ->whereBetween('updated_at', [$windowFrom, $windowTo])
            ->orderBy('updated_at')
            ->get();

        if ($stale->isEmpty()) {
            $this->info('Antrean verifikasi sehat — tidak ada yang menunggu > '.self::ALERT_AFTER_HOURS.' jam.');

            return self::SUCCESS;
        }

        $remaining = 24 - self::ALERT_AFTER_HOURS;

        $lines = $stale
            ->map(function (Reservation $r): string {
                $waited = now()->diffForHumans($r->updated_at, true);

                return "• <b>{$r->order_code}</b> — {$r->visitor?->name}, Rp ".number_format((float) $r->total_price, 0, ',', '.')." (menunggu {$waited})";
            })
            ->implode("\n");

        $message = "⏳ <b>PERINGATAN VERIFIKASI PEMBAYARAN</b>\n\n"
            ."{$stale->count()} order menunggu verifikasi lebih dari ".self::ALERT_AFTER_HOURS." jam:\n\n"
            ."{$lines}\n\n"
            ."Slot unit akan <b>auto-cancel dalam ~{$remaining} jam</b> jika tidak segera diverifikasi.\n"
            .'Buka dashboard Admin → Verifikasi Pembayaran.';

        $this->info($stale->count().' order menunggu verifikasi > '.self::ALERT_AFTER_HOURS.' jam.');

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram belum dikonfigurasi — peringatan hanya dicetak.');

            return self::SUCCESS;
        }

        $telegram->sendMessage($message);
        $this->info('Peringatan terkirim via Telegram.');

        return self::SUCCESS;
    }
}
