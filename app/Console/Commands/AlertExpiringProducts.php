<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AlertExpiringProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:alert-expiring {--days=3 : Produk yang kedaluwarsa dalam N hari (termasuk yang lewat) diberi alert}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi Telegram saat produk punya expired_date dekat/lewat (makanan & minuman UMKM)';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        $days = max(0, (int) $this->option('days'));
        $message = $this->buildMessage($days);

        if ($message === null) {
            $this->info("Tidak ada produk kedaluwarsa dalam {$days} hari ke depan.");

            return self::SUCCESS;
        }

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram belum dikonfigurasi — alert hanya dicetak.');
            $this->warn($message);

            return self::SUCCESS;
        }

        $telegram->sendMessage($message);
        $this->info('Alert kedaluwarsa terkirim via Telegram.');

        return self::SUCCESS;
    }

    /**
     * Teks alert kedaluwarsa (parse HTML Telegram), atau null bila tidak ada.
     * Dipakai command mandiri maupun ringkasan harian gabungan.
     */
    public function buildMessage(int $days = 3): ?string
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $horizon = $today->copy()->addDays($days);

        $expiring = Product::query()
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', $horizon->toDateString())
            ->orderBy('expired_date')
            ->get(['name', 'category', 'stock', 'expired_date']);

        if ($expiring->isEmpty()) {
            return null;
        }

        $lines = $expiring->map(function (Product $p) use ($today): string {
            // Selisih hari BULAT berbasis tanggal murni di timezone Jakarta
            // (hindari pecahan Carbon 3 & offset cast date UTC vs now Jakarta).
            $todayDate = Carbon::parse($today->toDateString(), 'Asia/Jakarta');
            $expiredDate = Carbon::parse($p->expired_date->toDateString(), 'Asia/Jakarta');
            $diff = $todayDate->diff($expiredDate);
            $daysAway = $diff->invert ? -$diff->days : $diff->days;

            if ($daysAway < 0) {
                $label = '🔴 KEDALUWARSA '.abs($daysAway).' hari lalu';
            } elseif ($daysAway === 0) {
                $label = '🟠 KEDALUWARSA HARI INI';
            } else {
                $label = '🟠 '.$expiredDate->translatedFormat('d M Y').' ('.$daysAway.' hari lagi)';
            }

            return '• <b>'.e($p->name).'</b> ('.e($p->category).') — '.$label.' · stok: '.$p->stock;
        })->implode("\n");

        return "⏳ <b>PRODUK KEDALUWARSA / AKAN KEDALUWARSA</b> (≤ {$days} hari)\n\n{$lines}\n\n"
            .'Cek rotasi stok di gerai & marking down bila perlu. Kelola lewat dashboard Admin → Produk.';
    }
}
