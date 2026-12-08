<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosTransaction;
use App\Models\PosTransactionDetail;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;

/**
 * Data display kasir makanan (kiosk): nomor urut antrean F&B yang otomatis
 * berubah saat ada transaksi baru (polling 5 dtk dari halaman display),
 * jumlah antrean offline khusus makanan/minuman (sewa, UMKM/souvenir, dan
 * sewa alat TIDAK dihitung), serta hitungan pesanan online hari ini.
 */
class DisplayFoodController extends Controller
{
    /** Kategori produk yang masuk antrean makanan & minuman. */
    private const FOOD_CATEGORIES = ['makanan', 'minuman'];

    public function index(): JsonResponse
    {
        $startUtc = now('Asia/Jakarta')->startOfDay()->utc();
        $endUtc = now('Asia/Jakarta')->endOfDay()->utc();

        // Transaksi POS hari ini yang memuat produk makanan/minuman.
        $foodTransactionIds = PosTransactionDetail::query()
            ->whereHas('product', fn ($q) => $q->whereIn('category', self::FOOD_CATEGORIES))
            ->distinct()
            ->pluck('pos_transaction_id');

        $foodTransactions = PosTransaction::query()
            ->with(['user:id,name', 'details.product:id,name,category'])
            ->whereIn('id', $foodTransactionIds)
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderBy('created_at')
            ->get();

        // Nomor urut antrean = urutan transaksi F&B hari ini (1..N);
        // transaksi baru → N bertambah → display berubah otomatis.
        $queueNumber = $foodTransactions->count();

        $items = $foodTransactions->values()->map(fn (PosTransaction $tx, int $i): array => [
            'seq' => $i + 1,
            'time' => $tx->created_at?->timezone('Asia/Jakarta')->format('H:i'),
            'cashier' => $tx->user?->name,
            'products' => $tx->details
                ->filter(fn (PosTransactionDetail $d): bool => in_array($d->product?->category, self::FOOD_CATEGORIES, true))
                ->map(fn (PosTransactionDetail $d): string => ($d->product?->name ?? 'produk').' ×'.$d->quantity)
                ->values()
                ->all(),
            'total' => (float) $tx->total_amount,
        ])->values();

        // Pesanan online hari ini (rentang UTC dari batas WIB — whereDate
        // pada created_at UTC vs tanggal WIB bisa geser sehari).
        $onlineToday = Reservation::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->where('status', '!=', 'cancelled')
            ->count();

        $onlineWaiting = Reservation::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->whereIn('status', ['pending', 'waiting_verification'])
            ->count();

        $offlineToday = PosTransaction::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->count();

        return response()->json([
            'queue_number' => $queueNumber,
            'items' => $items,
            'online_today' => $onlineToday,
            'online_waiting' => $onlineWaiting,
            'offline_today' => $offlineToday,
            'generated_at' => now('Asia/Jakarta')->format('H:i:s'),
        ]);
    }
}
