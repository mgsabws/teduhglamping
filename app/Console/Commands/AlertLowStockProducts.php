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
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $threshold = Setting::lowStockThreshold();
        $message = $this->buildMessage();

        if ($message === null) {
            $this->info("Semua stok produk di atas ambang {$threshold}.");

            return self::SUCCESS;
        }

        if (! $telegram->isConfigured()) {
            $this->warn('Telegram belum dikonfigurasi — alert hanya dicetak di log/console.');
            $this->warn($message);

            return self::SUCCESS;
        }

        $telegram->sendMessage($message);
        $this->info('Alert stok rendah terkirim via Telegram.');

        return self::SUCCESS;
    }

    /**
     * Teks alert stok rendah (parse HTML Telegram), atau null bila semua
     * stok sehat — dipakai command terjadwal maupun perintah /stok di bot.
     */
    public function buildMessage(): ?string
    {
        $threshold = Setting::lowStockThreshold();

        $lowStock = Product::query()
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->orderBy('name')
            ->get(['name', 'category', 'stock']);

        if ($lowStock->isEmpty()) {
            return null;
        }

        $lines = $lowStock
            ->map(fn (Product $p): string => '• <b>'.e($p->name).'</b> ('.e($p->category).') — stok: '.$p->stock)
            ->implode("\n");

        return "⚠️ <b>STOK PRODUK RENDAH</b> (≤ {$threshold})\n\n{$lines}\n\nSegera restock lewat dashboard Admin → Produk.";
    }
}
