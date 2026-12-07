<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\ReservationCancellationService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionVoidController extends Controller
{
    public function __invoke(
        Request $request,
        string $source,
        string $transactionId,
        ReservationCancellationService $cancellations,
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($source === 'online') {
            return $this->voidOnline($request, $transactionId, $validated['reason'], $cancellations);
        }

        if ($source !== 'pos') {
            abort(404);
        }

        $numericId = preg_replace('/^POS-/i', '', $transactionId);
        if ($numericId === null || ! ctype_digit($numericId)) {
            return response()->json(['message' => 'ID transaksi POS tidak valid.'], 422);
        }

        try {
            $transaction = DB::transaction(function () use ($request, $validated, $numericId, $cancellations): PosTransaction {
                $transaction = PosTransaction::query()->whereKey((int) $numericId)->lockForUpdate()->first();
                if ($transaction === null) {
                    throw new DomainException('Transaksi POS tidak ditemukan atau sudah dihapus.');
                }

                $transaction->load(['user', 'details.product', 'details.unit']);
                if ($transaction->details->isEmpty()) {
                    throw new DomainException('Transaksi tidak bisa dibatalkan karena rincian barang/sewanya kosong. Laporan dan stok tidak diubah.');
                }

                $detailsTotal = (float) $transaction->details->sum('subtotal');
                if (round($detailsTotal - (float) $transaction->total_amount, 2) !== 0.0) {
                    throw new DomainException('Transaksi tidak bisa dibatalkan karena jumlah rincian berbeda dari total pembayaran. Laporan dan stok tidak diubah.');
                }

                $expectedTicketCount = 0;
                $expectedReservationCount = 0;

                foreach ($transaction->details as $detail) {
                    if ($detail->product === null && $detail->unit === null) {
                        throw new DomainException('Transaksi tidak bisa dihapus karena data produk/unit terkait sudah tidak tersedia.');
                    }

                    if ($transaction->user?->role === 'checkin' && $detail->product?->category === 'tiket_masuk') {
                        $expectedTicketCount += $detail->quantity;
                    }

                    if (in_array($detail->unit?->type, ['glamping', 'aula'], true)) {
                        $expectedReservationCount += $detail->quantity;
                    }
                }

                $linkedTicketCount = Ticket::query()->where('pos_transaction_id', $transaction->id)->lockForUpdate()->count();
                if ($linkedTicketCount !== $expectedTicketCount) {
                    throw new DomainException('Transaksi tiket masuk lama tidak memiliki tautan data tiket yang lengkap, sehingga pembatalan otomatis tidak aman.');
                }

                $reservations = Reservation::query()
                    ->where('pos_transaction_id', $transaction->id)
                    ->lockForUpdate()
                    ->get();

                if ($reservations->count() !== $expectedReservationCount) {
                    throw new DomainException('Transaksi sewa lama tidak memiliki tautan reservasi yang lengkap, sehingga kapasitas tidak dapat dipulihkan dengan aman.');
                }

                foreach ($reservations as $reservation) {
                    if ($reservation->status === 'cancelled') {
                        continue;
                    }

                    if (! $cancellations->cancel($reservation, Reservation::PAID_STATUSES, 'void_pos_'.$transaction->id)) {
                        throw new DomainException('Reservasi terkait sudah digunakan atau tidak dapat dibatalkan.');
                    }
                }

                foreach ($transaction->details as $detail) {
                    if ($detail->product !== null) {
                        $detail->product->increment('stock', $detail->quantity);
                    } elseif (! in_array($detail->unit?->type, ['glamping', 'aula'], true)) {
                        $detail->unit->increment('stock', $detail->quantity);
                    }
                }

                if ($expectedTicketCount > 0) {
                    Ticket::query()->where('pos_transaction_id', $transaction->id)->delete();
                }

                $transaction->forceFill([
                    'voided_by' => $request->user()?->id,
                    'void_reason' => $validated['reason'],
                ])->save();
                $transaction->delete();

                return $transaction;
            });
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        AuditLogger::log(
            'pos.transaction_voided',
            'Transaksi POS '.$transactionId.' dibatalkan dari laporan.',
            $transaction,
            ['transaction_number' => $transactionId, 'reason' => $validated['reason']],
            $request,
            null,
            $transactionId,
        );

        return response()->json(['success' => true, 'message' => 'Transaksi POS dibatalkan, stok dipulihkan, dan data audit tetap tersimpan.']);
    }

    private function voidOnline(
        Request $request,
        string $transactionId,
        string $reason,
        ReservationCancellationService $cancellations,
    ): JsonResponse {
        $payment = Payment::query()
            ->where(function (Builder $query) use ($transactionId): void {
                $query->where('transaction_number', $transactionId)
                    ->orWhere('provider_transaction_id', $transactionId)
                    ->orWhere('provider_order_id', $transactionId)
                    ->orWhereHas('reservation', fn (Builder $reservationQuery) => $reservationQuery->where('order_code', $transactionId));
            })
            ->with('reservation')
            ->first();

        if ($payment === null || $payment->reservation === null) {
            return response()->json(['message' => 'Transaksi pembayaran tidak ditemukan.'], 404);
        }

        if ($payment->provider !== null || $payment->method === 'gateway') {
            return response()->json([
                'message' => 'Transaksi gateway harus dibatalkan atau direfund melalui penyedia pembayaran terlebih dahulu. Data tidak diubah.',
            ], 409);
        }

        $cancelled = $cancellations->cancel($payment->reservation, null, 'admin_void_'.$reason);
        if (! $cancelled) {
            return response()->json(['message' => 'Reservasi sudah check-in atau statusnya tidak dapat dibatalkan.'], 409);
        }

        AuditLogger::log(
            'payment.transaction_voided',
            'Pembayaran '.$transactionId.' dibatalkan dari laporan.',
            $payment->reservation,
            ['transaction_number' => $payment->transaction_number, 'reason' => $reason],
            $request,
            null,
            $transactionId,
        );

        return response()->json(['success' => true, 'message' => 'Pembayaran dan reservasi dibatalkan; bukti tetap tersimpan untuk audit.']);
    }
}
