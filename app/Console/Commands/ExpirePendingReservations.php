<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\ReservationCancellationService;
use App\Services\ReservationStatusNotifier;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class ExpirePendingReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:expire-pending
                            {--hours=1 : Batas waktu (jam) reservasi pending sebelum dibatalkan otomatis}
                            {--waiting-hours=24 : Batas waktu (jam) reservasi waiting_verification (bukti terunggah, belum diverifikasi) sebelum dibatalkan otomatis}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Batalkan reservasi pending/waiting_verification yang melewati batas waktu dan kembalikan stok produk tambahan';

    /**
     * Execute the console command.
     */
    public function handle(ReservationCancellationService $cancellations, ReservationStatusNotifier $notifier): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $hours = max(1, (int) $this->option('hours'));
        $waitingHours = max(1, (int) $this->option('waiting-hours'));
        $pendingCutoff = now()->subHours($hours);
        $waitingCutoff = now()->subHours($waitingHours);

        $pendingIds = Reservation::query()
            ->where('status', 'pending')
            ->where('created_at', '<', $pendingCutoff)
            ->whereDoesntHave('payment', function ($query): void {
                $this->activeGatewayPaymentConstraint($query);
            })
            ->pluck('id');

        // waiting_verification (bukti sudah diunggah) tidak boleh menahan slot
        // unit selamanya jika admin lama memverifikasi — batalkan setelah
        // ambang waktu agar slot kembali tersedia untuk pemesanan lain.
        $waitingIds = Reservation::query()
            ->where('status', 'waiting_verification')
            ->where('updated_at', '<', $waitingCutoff)
            ->whereDoesntHave('payment', function ($query): void {
                $this->activeGatewayPaymentConstraint($query);
            })
            ->pluck('id');

        $reservations = Reservation::query()
            ->whereIn('id', $pendingIds->concat($waitingIds))
            ->get();

        $cancelledPending = 0;
        $cancelledWaiting = 0;

        foreach ($reservations as $reservation) {
            $status = $reservation->status;
            $allowed = $status === 'waiting_verification'
                ? ['waiting_verification']
                : ['pending'];

            if (! $cancellations->cancel($reservation, $allowed, 'expired')) {
                continue;
            }

            // Infokan tamu via WhatsApp bahwa ordernya kedaluwarsa (fire-and-forget).
            $notifier->notifyExpired($reservation, $status === 'waiting_verification' ? 'unverified' : 'unpaid');

            if ($status === 'waiting_verification') {
                $cancelledWaiting++;
            } else {
                $cancelledPending++;
            }
        }

        $this->info("Reservasi pending kedaluwarsa dibatalkan: {$cancelledPending} (batas {$hours} jam).");
        $this->info("Reservasi waiting_verification kedaluwarsa dibatalkan: {$cancelledWaiting} (batas {$waitingHours} jam).");

        return self::SUCCESS;
    }

    /**
     * Reservasi dengan transaksi gateway Midtrans yang masih aktif tidak boleh
     * dibatalkan otomatis — tamu masih bisa menyelesaikannya.
     *
     * @param  Builder<Reservation>|Builder<mixed>  $query
     */
    protected function activeGatewayPaymentConstraint($query): void
    {
        $query->where('provider', 'midtrans')
            ->where('status', 'pending')
            ->where(function ($sub): void {
                $sub->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }
}
