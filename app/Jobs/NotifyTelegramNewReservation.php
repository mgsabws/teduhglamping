<?php

namespace App\Jobs;

use App\Models\Reservation;
use App\Services\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NotifyTelegramNewReservation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $reservationId;

    public function __construct(int $reservationId)
    {
        $this->reservationId = $reservationId;
    }

    public function handle(TelegramBotService $telegram): void
    {
        // Only send if Telegram is configured (admin chat)
        if (! $telegram->isConfigured()) {
            Log::info('Telegram not configured, skipping new reservation notification');

            return;
        }

        $reservation = Reservation::query()
            ->with(['visitor', 'unit', 'addons.product'])
            ->find($this->reservationId);

        if ($reservation === null) {
            Log::warning('Reservation not found for Telegram notification', ['id' => $this->reservationId]);

            return;
        }

        $caption = $this->buildCaption($reservation);

        try {
            $result = $telegram->sendMessage($caption);

            if ($result === null) {
                Log::warning('Failed to send Telegram new reservation notification', [
                    'reservation_id' => $this->reservationId,
                    'order_code' => $reservation->order_code,
                ]);
            } else {
                Log::info('Telegram new reservation notification sent', [
                    'reservation_id' => $this->reservationId,
                    'order_code' => $reservation->order_code,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Telegram new reservation notification exception', [
                'reservation_id' => $this->reservationId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function buildCaption(Reservation $reservation): string
    {
        $visitor = $reservation->visitor;
        $addons = $reservation->addons->map(fn ($a) => ($a->product?->name ?? 'Produk').' x'.$a->quantity)->implode(', ');

        $lines = [];
        $lines[] = '🔔 <b>PESANAN BARU</b>';
        $lines[] = '';
        $lines[] = '📋 Order: <code>'.e($reservation->order_code).'</code>';
        $lines[] = '👤 Nama: '.e($visitor?->name ?? '-');
        $lines[] = '📱 WA: '.e($visitor?->whatsapp_number ?? '-');
        $lines[] = '🏷️ Unit: '.e($reservation->unit?->name ?? 'Tiket Masuk');
        $lines[] = '📅 Check-in: '.$reservation->check_in_date?->format('d M Y');
        $lines[] = '📅 Check-out: '.$reservation->check_out_date?->format('d M Y');
        $lines[] = '💰 Total: Rp '.number_format((float) $reservation->total_price, 0, ',', '.');

        if ($addons !== '') {
            $lines[] = '📦 Add-ons: '.e($addons);
        }

        $lines[] = '';
        $lines[] = '⏳ Status: <b>Menunggu Pembayaran</b>';
        $lines[] = '';
        $lines[] = 'Notifikasi berikutnya akan dikirim setelah pelanggan mengunggah bukti pembayaran.';

        return implode("\n", $lines);
    }

    public function tags(): array
    {
        return ['telegram', 'new-reservation-'.$this->reservationId];
    }
}
