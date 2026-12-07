<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosHold;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pesanan ditahan (hold) kasir: menyimpan snapshot keranjang sementara agar
 * pelanggan berikutnya bisa dilayani dulu. Items TIDAK divalidasi stok/harga
 * di sini — checkout sungguhan yang memvalidasi ulang dari DB (hold hanya
 * draft); harga/stok disegarkan UI saat resume.
 */
class PosHoldController extends Controller
{
    /**
     * Daftar hold milik kasir login (dibersihkan lazily: > 24 jam dihapus).
     */
    public function index(Request $request): JsonResponse
    {
        PosHold::query()
            ->where('user_id', $request->user()->id)
            ->where('created_at', '<', now()->subDay())
            ->delete();

        $holds = PosHold::query()
            ->where('user_id', $request->user()->id)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'holds' => $holds->map(fn (PosHold $hold): array => [
                'id' => $hold->id,
                'note' => $hold->note,
                'items' => $hold->items ?? [],
                'item_count' => count($hold->items ?? []),
                'created_at' => $hold->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'note' => ['nullable', 'string', 'max:100'],
        ]);

        $hold = PosHold::create([
            'user_id' => $request->user()->id,
            'items' => $validated['items'],
            'note' => $validated['note'] ?? null,
        ]);

        return response()->json([
            'message' => 'Pesanan ditahan. Lanjutkan pelanggan berikutnya — hold tersedia di tombol "Tahan".',
            'hold' => [
                'id' => $hold->id,
                'note' => $hold->note,
                'created_at' => $hold->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function destroy(Request $request, PosHold $hold): JsonResponse
    {
        // Hold bersifat pribadi per kasir — milik lain tidak terlihat/bisa dihapus.
        if ($hold->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Hold tidak ditemukan.'], 404);
        }

        $hold->delete();

        return response()->json(['message' => 'Hold dihapus.']);
    }
}
