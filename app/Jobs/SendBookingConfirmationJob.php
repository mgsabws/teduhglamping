<?php

namespace App\Jobs;

use App\Models\Reservation;
use App\Services\ReservationStatusNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Konfirmasi WhatsApp sesaat setelah booking dibuat (kode order + item +
 * total + langkah pembayaran) — dikirim via worker queue agar request
 * pemesanan tidak terseret gateway; gateway mati = booking tetap sukses.
 */
class SendBookingConfirmationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var int
     */
    protected $reservationId;

    public function __construct(int $reservationId)
    {
        $this->reservationId = $reservationId;
    }

    public function handle(ReservationStatusNotifier $notifier): void
    {
        // Gateway WhatsApp belum dikonfigurasi → lewati diam-diam (bukan gagal).
        if (blank(config('services.fonnte.token'))) {
            return;
        }

        $reservation = Reservation::query()
            ->with(['visitor', 'unit'])
            ->find($this->reservationId);

        if (! $reservation) {
            Log::error("Reservation #{$this->reservationId} not found when sending booking confirmation.");

            return;
        }

        try {
            $notifier->notifyBookingCreated($reservation);
        } catch (Throwable $e) {
            // Gateway gagal (kuota/jaringan) — booking sudah tersimpan; catat
            // lalu biar retry queue mencoba ulang.
            Log::warning('Konfirmasi WhatsApp booking gagal', [
                'reservation_id' => $this->reservationId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
