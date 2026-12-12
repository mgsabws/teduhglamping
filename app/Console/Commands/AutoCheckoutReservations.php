<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\AuditLogger;
use App\Services\ReservationStatusNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AutoCheckoutReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:auto-checkout';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tandai checked_out reservasi yang tiketnya sudah dipakai check-in dan waktu check-out-nya telah lewat';

    /**
     * Status yang mungkin masih "berkunjung": paid/confirmed (scan gate
     * memindahkan paid → confirmed) serta checked_in bila suatu saat
     * alur check-in menandai status ini secara eksplisit.
     *
     * @var list<string>
     */
    private const VISITING_STATUSES = ['paid', 'confirmed', 'checked_in'];

    /**
     * Execute the console command.
     */
    public function handle(ReservationStatusNotifier $notifier): int
    {
        try {
            // Health check: skip silently jika database tidak tersedia
            \DB::connection()->getPdo();
        } catch (\Exception $e) {
            $this->warn('Database tidak tersedia: '.$e->getMessage());

            return self::SUCCESS;
        }

        $now = now('Asia/Jakarta');

        // Hanya reservasi yang TERBUKTI check-in (tiket ter-scan di gate) yang
        // ditandai selesai. Paid/confirmed tanpa scan = no-show — dibiarkan
        // agar admin memutuskan (refund/batal), bukan diklaim "checked out".
        $candidates = Reservation::query()
            ->whereIn('status', self::VISITING_STATUSES)
            ->whereHas('ticket', fn ($query) => $query->where('is_used', true))
            ->whereNotNull('check_out_date')
            ->get(['id', 'visitor_id', 'order_code', 'status', 'check_out_date', 'check_out_time']);

        $due = $candidates->filter(function (Reservation $reservation): bool {
            $checkOutAt = Carbon::parse(
                $reservation->check_out_date->toDateString().' '.($reservation->check_out_time ?: '12:00:00'),
                'Asia/Jakarta',
            );

            return $checkOutAt->isPast();
        });

        if ($due->isEmpty()) {
            $this->info('Tidak ada reservasi yang jatuh tempo check-out.');

            return self::SUCCESS;
        }

        foreach ($due as $reservation) {
            $reservation->update(['status' => 'checked_out']);

            // Undangan ulasan via WA (fire-and-forget — kegagalan tidak
            // membatalkan check-out otomatis).
            $notifier->notifyReviewInvite($reservation);
        }

        AuditLogger::log(
            'reservation.auto_checked_out',
            $due->count().' reservasi ditandai checked_out otomatis (waktu check-out terlewat, tiket sudah ter-scan).',
            null,
            [
                'count' => $due->count(),
                'order_codes' => $due->take(50)->pluck('order_code')->all(),
            ],
        );

        $this->info($due->count().' reservasi ditandai checked_out otomatis.');

        return self::SUCCESS;
    }
}
