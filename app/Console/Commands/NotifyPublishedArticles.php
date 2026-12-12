<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;

/**
 * Notifikasi Telegram owner saat artikel tayang (jadwal otomatis tengah
 * malam ATAU publish manual hari itu) — sekali per artikel
 * (published_notified_at), owner tahu tanpa perlu cek dashboard.
 */
class NotifyPublishedArticles extends Command
{
    protected $signature = 'cms:notify-published';

    protected $description = 'Kirim Telegram owner untuk artikel yang baru tayang (anti-dobel per artikel)';

    public function handle(TelegramBotService $telegram): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $today = now('Asia/Jakarta')->toDateString();

        $articles = Article::query()
            ->where('is_published', true)
            ->whereDate('published_at', $today)
            ->whereNull('published_notified_at')
            ->orderBy('published_at')
            ->get();

        if ($articles->isEmpty()) {
            $this->info('Tidak ada artikel baru yang perlu dinotifikasi.');

            return self::SUCCESS;
        }

        if (! $telegram->isConfigured()) {
            $this->error('Telegram bot belum dikonfigurasi — notifikasi dilewati.');

            return self::FAILURE;
        }

        $sent = 0;

        foreach ($articles as $article) {
            $ok = $telegram->sendMessage(sprintf(
                "📰 <b>Artikel baru tayang</b>\n\n%s\n\n🔗 %s\n🕒 %s WIB",
                e($article->title),
                e(route('artikel.show', $article->slug, true)),
                now('Asia/Jakarta')->format('d/m/Y H:i'),
            ));

            if ($ok !== null) {
                $article->update(['published_notified_at' => now()]);
                $sent++;
            }
        }

        $this->info("Notifikasi terkirim: {$sent} artikel.");

        return $sent > 0 ? self::SUCCESS : self::FAILURE;
    }
}
