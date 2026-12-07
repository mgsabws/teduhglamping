<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Setting;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class AlertLowStockProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:alert-low-stock';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi Telegram saat stok produk di bawah ambang (Setting: low_stock_threshold, default 5)';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        $threshold = Setting::lowStockThreshold();

        $lowStock = Product::query()
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->orderBy('name')
            ->get(['name', 'category', 'stock']);

        if ($lowStock->isEmpty()) {
            $this->info("Semua stok produk di atas ambang {$threshold}.");

            return self::SUCCESS;
        }

        $lines = $lowStock
            ->map(fn (Product $p): string => '• <b>'.e($p->name).'</b> ('.e($p->category).') — stok: '.$p->stock)
            ->implode("\n");

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram belum dikonfigurasi — alert hanya dicetak di log/console.');
            $this->warn("Stok rendah (≤ {$threshold}):\n".$lowStock->map(fn (Product $p) => "- {$p->name}: stok {$p->stock}")->implode("\n"));

            return self::SUCCESS;
        }

        $telegram->sendMessage(
            "⚠️ <b>STOK PRODUK RENDAH</b> (≤ {$threshold})\n\n{$lines}\n\nSegera restock lewat dashboard Admin → Produk."
        );

        $this->info('Alert stok rendah terkirim via Telegram: '.$lowStock->count().' produk.');

        return self::SUCCESS;
    }
}
