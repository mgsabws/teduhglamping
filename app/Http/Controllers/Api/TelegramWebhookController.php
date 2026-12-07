<?php

namespace App\Http\Controllers\Api;

use App\Console\Commands\AlertLowStockProducts;
use App\Console\Commands\AlertPendingVerification;
use App\Console\Commands\SendDailySummary;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\PaymentService;
use App\Services\TelegramBotService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected TelegramBotService $telegram,
        protected PaymentService $payments,
        protected SendDailySummary $dailySummary,
        protected AlertLowStockProducts $lowStockAlert,
        protected AlertPendingVerification $pendingVerificationAlert,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $secret = config('services.telegram.webhook_secret');

        if (! filled($secret)) {
            Log::critical('Telegram webhook rejected because its secret token is not configured.');

            return response()->json(['ok' => false], 503);
        }

        $provided = $request->header('X-Telegram-Bot-Api-Secret-Token');

        if (! hash_equals($secret, (string) $provided)) {
            return response()->json(['ok' => false], 403);
        }

        $update = $request->all();

        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);
        }

        if (isset($update['message']['text'])) {
            $this->handleCommand($update['message']);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Perintah teks dari chat admin resmi: /laporan, /stok, /antrean, /bantuan.
     * Sumber teks = builder milik command yang sama dengan notifikasi terjadwal
     * (satu logika, tanpa duplikasi query/format).
     */
    protected function handleCommand(array $message): void
    {
        $chatId = (int) ($message['chat']['id'] ?? 0);

        // Otorisasi sama seperti callback: hanya chat admin resmi yang boleh
        // meminta data bisnis (rekap, stok, antrean).
        $allowedChatId = config('services.telegram.chat_id');

        if (filled($allowedChatId) && (string) $chatId !== (string) $allowedChatId) {
            Log::warning('Telegram perintah diabaikan: bukan dari chat admin resmi', ['chat_id' => $chatId]);

            return;
        }

        $text = trim((string) ($message['text'] ?? ''));

        // Pesan biasa diabaikan — bot hanya merespons perintah.
        if (! preg_match('#^/([a-zA-Z_]+)(@\w+)?(\s|$)#', $text, $m)) {
            return;
        }

        $command = strtolower($m[1]);

        $reply = match ($command) {
            'laporan' => $this->dailySummary->buildMessage(),
            'stok' => $this->lowStockAlert->buildMessage() ?? '✅ <b>STOK SEHAT</b> — semua produk di atas ambang aman.',
            'antrean' => $this->pendingVerificationAlert->buildQueueSummary(),
            'bantuan', 'start', 'help' => $this->helpText(),
            default => "Perintah <b>/{$command}</b> tidak dikenali.\n\n".$this->helpText(),
        };

        // Batas pesan Telegram: 4096 karakter.
        if (mb_strlen($reply) > 4000) {
            $reply = mb_substr($reply, 0, 3900).'…';
        }

        $this->telegram->sendMessage($reply);
    }

    protected function helpText(): string
    {
        return "🤖 <b>PERINTAH TEDUH BOT</b>\n\n"
            ."/laporan — rekap penjualan hari ini (online + POS)\n"
            ."/stok — produk dengan stok menipis\n"
            ."/antrean — antrean verifikasi pembayaran saat ini\n"
            ."/bantuan — daftar perintah ini\n\n"
            .'Notifikasi otomatis juga dikirim sesuai jadwal: rekap harian (21:00), alert stok rendah (08:00), reminder check-in tamu (19:00), peringatan antrean verifikasi (per jam).';
    }

    protected function handleCallback(array $callback): void
    {
        $data = (string) ($callback['data'] ?? '');
        $callbackId = (string) ($callback['id'] ?? '');
        $message = $callback['message'] ?? [];
        $chatId = (int) ($message['chat']['id'] ?? 0);
        $messageId = (int) ($message['message_id'] ?? 0);

        // Otorisasi callback: hanya chat admin resmi (chat_id yang dipakai bot
        // untuk mengirim notifikasi) yang boleh verify/reject. Mencegah pesan
        // yang diferuskan ke pihak lain tetap dapat mengeksekusi aksi.
        $allowedChatId = config('services.telegram.chat_id');

        if (filled($allowedChatId) && (string) $chatId !== (string) $allowedChatId) {
            Log::warning('Telegram callback diabaikan: bukan dari chat admin resmi', [
                'chat_id' => $chatId,
                'callback_data' => $data,
            ]);
            $this->telegram->answerCallbackQuery($callbackId, 'Aksi hanya dapat dilakukan dari chat admin resmi.');

            return;
        }

        if (! preg_match('/^(v|r):(\d+)$/', $data, $m)) {
            $this->telegram->answerCallbackQuery($callbackId, 'Aksi tidak dikenali.');

            return;
        }

        $action = $m[1];
        $reservationId = (int) $m[2];

        $reservation = Reservation::query()
            ->with(['visitor', 'unit', 'payment', 'ticket'])
            ->find($reservationId);

        if ($reservation === null) {
            $this->telegram->answerCallbackQuery($callbackId, 'Reservasi tidak ditemukan.');

            return;
        }

        if ($action === 'v') {
            $this->verify($reservation, $callbackId, $chatId, $messageId);
        } else {
            $this->reject($reservation, $callbackId, $chatId, $messageId);
        }
    }

    protected function verify(Reservation $reservation, string $callbackId, int $chatId, int $messageId): void
    {
        try {
            $result = $this->payments->verify($reservation->id, true, request(), 'telegram');

            if ($result['already_processed']) {
                $this->telegram->answerCallbackQuery($callbackId, 'Pembayaran sudah diproses.');

                return;
            }

            $this->telegram->answerCallbackQuery($callbackId, 'Pembayaran diverifikasi ✅');

            $text = "✅ <b>Diverifikasi</b>\n\nOrder <code>{$reservation->order_code}</code> telah diverifikasi.\nE-ticket sedang dikirim ke WhatsApp tamu.";

            if ($messageId > 0 && $chatId > 0) {
                $this->telegram->editMessageCaption($chatId, $messageId, $text, ['inline_keyboard' => []]);
            }
        } catch (ModelNotFoundException) {
            $this->telegram->answerCallbackQuery($callbackId, 'Pembayaran sudah diproses.');
        } catch (\Throwable $e) {
            Log::error('Telegram verify failed', ['reservation_id' => $reservation->id, 'error' => $e->getMessage()]);
            $this->telegram->answerCallbackQuery($callbackId, 'Gagal verifikasi. Cek log.');
        }
    }

    protected function reject(Reservation $reservation, string $callbackId, int $chatId, int $messageId): void
    {
        $cancelled = $this->payments->reject($reservation, request(), 'telegram');

        if ($cancelled) {
            $this->telegram->answerCallbackQuery($callbackId, 'Pesanan ditolak ❌');

            $text = "❌ <b>Ditolak</b>\n\nOrder <code>{$reservation->order_code}</code> dibatalkan.\nStok produk tambahan dikembalikan.";

            if ($messageId > 0 && $chatId > 0) {
                $this->telegram->editMessageCaption($chatId, $messageId, $text, ['inline_keyboard' => []]);
            }
        } else {
            $this->telegram->answerCallbackQuery($callbackId, 'Tidak dapat dibatalkan pada status ini.');
        }
    }
}
