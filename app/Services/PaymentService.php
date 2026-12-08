<?php

namespace App\Services;

use App\Jobs\SendETicketJob;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(
        protected ReservationCancellationService $cancellations,
        protected ReservationStatusNotifier $statusNotifier,
    ) {
        //
    }

    /**
     * Verifikasi pembayaran reservasi secara atomik, terbitkan e-ticket, dan kirim WhatsApp.
     *
     * @return array{reservation: Reservation, already_processed: bool, before: array<string, mixed>}
     */
    public function verify(int $reservationId, bool $requirePayment = true, ?Request $request = null, string $channel = 'admin'): array
    {
        $result = DB::transaction(function () use ($reservationId, $requirePayment): array {
            $reservation = Reservation::query()
                ->with('payment')
                ->lockForUpdate()
                ->findOrFail($reservationId);

            $payment = Payment::query()
                ->where('reservation_id', $reservation->id)
                ->lockForUpdate()
                ->first();

            if ($requirePayment && $payment === null) {
                throw (new ModelNotFoundException)->setModel(Payment::class);
            }

            if ($payment !== null && ! in_array($payment->status, ['pending', 'waiting_verification'], true)) {
                return [
                    'reservation' => $reservation->fresh(['payment', 'ticket']),
                    'already_processed' => true,
                    'before' => [],
                ];
            }

            // Whitelist status: hanya reservasi yang masih menunggu pembayaran
            // yang boleh diverifikasi. Status paid/confirmed (sudah diproses)
            // maupun cancelled (dibatalkan) tidak boleh "dihidupkan" kembali —
            // sebelumnya reservasi cancelled bisa berubah jadi paid lewat jalur
            // web admin (requirePayment=false).
            if (! in_array($reservation->status, ['pending', 'waiting_verification'], true)) {
                return [
                    'reservation' => $reservation->fresh(['payment', 'ticket']),
                    'already_processed' => true,
                    'before' => [],
                ];
            }

            $before = [
                'payment_status' => $payment?->status,
                'reservation_status' => $reservation->status,
            ];

            if ($payment !== null) {
                $payment->update([
                    'status' => 'verified',
                    'verified_at' => $payment->verified_at ?? now(),
                ]);
            }

            $reservation->update(['status' => 'paid']);
            $reservation->ensureTicket();

            return [
                'reservation' => $reservation->fresh(['payment', 'ticket']),
                'already_processed' => false,
                'before' => $before,
            ];
        });

        if ($result['already_processed']) {
            return $result;
        }

        /** @var Reservation $reservation */
        $reservation = $result['reservation'];

        SendETicketJob::dispatchSync($reservation->id);

        Log::info('Pembayaran diverifikasi', [
            'channel' => $channel,
            'reservation_id' => $reservation->id,
            'order_code' => $reservation->order_code,
            'payment_status' => $reservation->payment?->status,
            'reservation_status' => $reservation->status,
        ]);

        AuditLogger::log(
            'payment.verified',
            'Pembayaran diverifikasi ('.$channel.') untuk '.$reservation->order_code,
            $reservation,
            [
                'channel' => $channel,
                'order_code' => $reservation->order_code,
                'payment_id' => $reservation->payment?->id,
                'from' => $result['before'],
                'to' => [
                    'payment_status' => $reservation->payment?->status,
                    'reservation_status' => $reservation->status,
                ],
            ],
            $request,
            null,
            $reservation->order_code
        );

        return $result;
    }

    /**
     * Tolak pembayaran dan batalkan reservasi beserta pemulihan stok addon.
     */
    public function reject(Reservation $reservation, ?Request $request = null, string $channel = 'admin', ?string $reason = null): bool
    {
        $beforeStatus = $reservation->status;
        $cancelled = $this->cancellations->cancel($reservation);

        if ($cancelled) {
            AuditLogger::log(
                'payment.rejected',
                'Pembayaran ditolak dan reservasi dibatalkan ('.$channel.'): '.$reservation->order_code,
                $reservation,
                [
                    'channel' => $channel,
                    'order_code' => $reservation->order_code,
                    'from_status' => $beforeStatus,
                    'to_status' => 'cancelled',
                    'reason' => $reason,
                ],
                $request,
                null,
                $reservation->order_code
            );

            // Beri tahu tamu via WhatsApp agar tidak menebak-nebak (fire-and-forget).
            $this->statusNotifier->notifyPaymentRejected($reservation);
        }

        return $cancelled;
    }
}
