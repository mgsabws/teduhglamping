<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\ReservationCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuestCancelController extends Controller
{
    /**
     * Pembatalan mandiri oleh tamu melalui halaman lacak status.
     *
     * Hanya reservasi `pending` (belum membayar) yang boleh dibatalkan sendiri —
     * order berstatus pembayaran (waiting_verification/paid/confirmed) harus
     * melalui admin agar bukti transfer & potensi refund ditangani manusia.
     * Order code berfungsi sebagai secrets (sama seperti pencarian status).
     */
    public function __invoke(Request $request, ReservationCancellationService $cancellations): JsonResponse
    {
        $request->validate([
            'order_code' => ['required', 'string', 'max:64'],
        ]);

        $reservation = Reservation::query()
            ->where('order_code', $request->string('order_code')->toString())
            ->first();

        if ($reservation === null) {
            return response()->json([
                'message' => 'Order code tidak ditemukan.',
            ], 404);
        }

        if ($reservation->status !== 'pending') {
            return response()->json([
                'message' => 'Reservasi ini sudah melewati tahap pembayaran dan tidak bisa dibatalkan mandiri. Silakan hubungi admin Wisata Teduh.',
            ], 422);
        }

        $cancelled = $cancellations->cancel($reservation, ['pending'], 'guest_self_cancel');

        if (! $cancelled) {
            return response()->json([
                'message' => 'Reservasi tidak dapat dibatalkan (status sudah berubah). Muat ulang halaman ini.',
            ], 409);
        }

        return response()->json([
            'message' => 'Reservasi berhasil dibatalkan. Slot unit telah dilepas kembali.',
        ]);
    }
}