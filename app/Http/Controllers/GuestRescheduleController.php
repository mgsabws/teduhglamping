<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\ReservationRescheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GuestRescheduleController extends Controller
{
    /**
     * Geser tanggal sendiri oleh tamu melalui halaman lacak status.
     *
     * Hanya reservasi `pending` (belum membayar) — konsisten dengan pembatalan
     * mandiri; order paid/confirmed harus lewat admin agar pembayaran &
     * refund ditangani manusia. Order code berfungsi sebagai secrets.
     */
    public function __invoke(Request $request, ReservationRescheduleService $reschedules): JsonResponse
    {
        $request->validate([
            'order_code' => ['required', 'string', 'max:64'],
            'new_check_in' => ['required', 'date', 'after_or_equal:'.now('Asia/Jakarta')->toDateString()],
        ], [
            'new_check_in.after_or_equal' => 'Tanggal baru tidak boleh sebelum hari ini.',
            'new_check_in.required' => 'Pilih tanggal check-in baru dulu ya.',
        ]);

        $reservation = Reservation::query()
            ->where('order_code', $request->string('order_code')->toString())
            ->first();

        if ($reservation === null) {
            return response()->json([
                'message' => 'Order code tidak ditemukan.',
                'success' => false,
            ], 404);
        }

        $result = $reschedules->reschedule(
            $reservation,
            Carbon::parse($request->input('new_check_in'), 'Asia/Jakarta'),
        );

        return response()->json([
            'message' => $result['message'],
            'success' => $result['success'],
        ], $result['success'] ? 200 : 422);
    }
}