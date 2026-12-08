<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class ReservationCancellationService
{
    /**
     * Status yang boleh dibatalkan (manual admin maupun kadaluwarsa otomatis).
     *
     * @var list<string>
     */
    private const CANCELLABLE_STATUSES = ['pending', 'waiting_verification', 'paid', 'confirmed'];

    /**
     * Batalkan reservasi dan kembalikan stok produk tambahan yang dipotong
     * saat pesanan dibuat. Slot unit tidak perlu dikembalikan karena
     * ketersediaan unit dihitung dari reservasi berstatus aktif
     * (lihat AvailabilityService::BLOCKING_STATUSES), bukan dari kolom stock.
     */
    public function cancel(Reservation $reservation, ?array $allowedStatuses = null, string $reason = 'manual'): bool
    {
        $allowed = $allowedStatuses ?? self::CANCELLABLE_STATUSES;

        return DB::transaction(function () use ($reservation, $allowed, $reason): bool {
            $locked = Reservation::query()
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null || ! in_array($locked->status, $allowed, true)) {
                return false;
            }

            $statusBefore = $locked->status;
            $payment = $locked->payment()->first();
            $paymentStatusBefore = $payment?->status;

            $locked->update(['status' => 'cancelled']);

            // Tandai pembayaran terkait sebagai ditolak agar tidak lagi muncul
            // di antrean verifikasi (bell badge & halaman verifikasi).
            $locked->payment()->update([
                'status' => 'rejected',
                'gateway_payload' => array_merge(
                    (array) ($payment?->gateway_payload ?? []),
                    ['cancellation_reason' => $reason],
                ),
            ]);

            foreach ($locked->addons()->with('product')->get() as $addon) {
                if ($addon->product !== null) {
                    $addon->product->increment('stock', $addon->quantity);
                }
            }

            // Voucher: kuota pemakaian dilepas kembali bila reservasi memakai
            // voucher — pembatalan/kadaluwarsa/penolakan tidak boleh menyita
            // kuota promo (guest lain masih boleh memakainya).
            if ($locked->voucher_id !== null) {
                Voucher::query()
                    ->whereKey($locked->voucher_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            // Jejak audit eksplisit: status sebelum/sesudah + status pembayaran
            // (mis. verified → rejected saat pembatalan reservasi paid) supaya
            // tidak ada jejak yang "kabur" saat auditTrail ditelaah admin.
            AuditLogger::log(
                'reservation.cancelled',
                'Reservasi dibatalkan (alasan: '.$reason.'): '.$locked->order_code,
                $locked,
                [
                    'order_code' => $locked->order_code,
                    'reservation_id' => $locked->id,
                    'reason' => $reason,
                    'from_status' => $statusBefore,
                    'to_status' => 'cancelled',
                    'payment_id' => $payment?->id,
                    'payment_status_before' => $paymentStatusBefore,
                    'payment_status_after' => 'rejected',
                ],
            );

            return true;
        });
    }
}
