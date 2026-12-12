<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class AlertProductsDaily extends Command
{
    protected $signature = 'products:alert-daily {--days=3 : Jendela kedaluwarsa dalam hari}';

    protected $description = 'Satu pesan Telegram harian: stok rendah + produk kedaluwarsa';

    /**
     * Gabungkan dua alert menjadi SATU pesan agar kanal Telegram tidak penuh.
     * Command lama (products:alert-low-stock / products:alert-expiring) tetap
     * tersedia untuk pengecekan manual & perintah /stok di bot.
     */
    public function handle(TelegramBotService $telegram): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $lowStock = app(AlertLowStockProducts::class)->buildMessage();
        $expiring = app(AlertExpiringProducts::class)->buildMessage(max(0, (int) $this->option('days')));

        $parts = array_filter([$lowStock, $expiring]);

        if ($parts === []) {
            $this->info('Stok & kedaluwarsa sehat — tidak ada alert.');

            return self::SUCCESS;
        }

        $message = implode("\n\n──────────\n\n", $parts);

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram belum dikonfigurasi — ringkasan hanya dicetak.');
            $this->warn($message);

            return self::SUCCESS;
        }

        $telegram->sendMessage($message);
        $this->info('Ringkasan stok & kedaluwarsa terkirim via Telegram (1 pesan).');

        return self::SUCCESS;
    }
}
