<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuestReviewController extends Controller
{
    /**
     * Ulasan tamu setelah kunjungan — satu ulasan per reservasi, hanya untuk
     * reservasi yang sudah benar-benar dikunjungi (status checked_out atau
     * tiketnya ter-scan check-in). Order code berfungsi sebagai secrets.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'order_code' => ['required', 'string', 'max:64'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Beri rating dulu ya (1–5 bintang).',
            'rating.between' => 'Rating harus 1–5 bintang.',
            'comment.max' => 'Komentar terlalu panjang (maks 1000 karakter).',
        ]);

        $reservation = Reservation::query()
            ->with(['ticket', 'review'])
            ->where('order_code', $request->string('order_code')->toString())
            ->first();

        if ($reservation === null) {
            return response()->json(['message' => 'Order code tidak ditemukan.', 'success' => false], 404);
        }

        $visited = $reservation->status === 'checked_out' || $reservation->ticket?->is_used === true;

        if (! $visited) {
            return response()->json([
                'message' => 'Ulasan baru bisa diberikan setelah kunjunganmu (check-in/check-out).',
                'success' => false,
            ], 422);
        }

        if ($reservation->review !== null) {
            return response()->json([
                'message' => 'Terima kasih! Reservasi ini sudah kamu ulas.',
                'success' => false,
            ], 422);
        }

        Review::create([
            'reservation_id' => $reservation->id,
            'rating' => (int) $request->input('rating'),
            'comment' => $request->filled('comment') ? $request->string('comment')->toString() : null,
        ]);

        return response()->json([
            'message' => 'Terima kasih atas ulasanmu! ⭐ Masukanmu membantu Wisata Teduh menjadi lebih baik.',
            'success' => true,
        ], 201);
    }
}