<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosTransaction;
use App\Models\PosTransactionDetail;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Data display kiosk per ROLE kasir — ada 2 line layanan: kasir makanan
 * (fokus makanan/minuman sederhana) & kasir utama (mengurus semuanya).
 * Nomor antrean tiap display = transaksi POS hari ini yang DIPROSES kasir
 * role tersebut (line terpisah → nomor berbeda antar display), dan otomatis
 * RESET tiap 00:00 WIB karena hitungan hanya dalam rentang hari ini.
 * Kartu konteks global: F&B hari ini (semua kasir), pesanan online, dan
 * total transaksi offline.
 */
class DisplayFoodController extends Controller
{
    /** Kategori produk yang dihitung sebagai F&B pada kartu konteks. */
    private const FOOD_CATEGORIES = ['makanan', 'minuman'];

    public function index(): JsonResponse
    {
        $role = Auth::user()?->role ?? '';
        $roleUserIds = User::query()->where('role', $role)->pluck('id');

        // Rentang "hari ini" versi WIB → hitungan reset otomatis jam 00:00.
        $startUtc = now('Asia/Jakarta')->startOfDay()->utc();
        $endUtc = now('Asia/Jakarta')->endOfDay()->utc();

        // Antrean line role ini: transaksi POS hari ini milik kasir role ini.
        $queueTransactions = PosTransaction::query()
            ->with(['user:id,name', 'details.product:id,name,category'])
            ->whereIn('user_id', $roleUserIds)
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderBy('created_at')
            ->get();

        $queueNumber = $queueTransactions->count();

        $items = $queueTransactions->values()->map(fn (PosTransaction $tx, int $i): array => [
            'seq' => $i + 1,
            'time' => $tx->created_at?->timezone('Asia/Jakarta')->format('H:i'),
            'cashier' => $tx->user?->name,
            'products' => $tx->details
                ->map(fn (PosTransactionDetail $d): string => ($d->product?->name ?? 'produk').' ×'.$d->quantity)
                ->values()
                ->all(),
            'total' => (float) $tx->total_amount,
        ])->values();

        // Kartu konteks global (semua kasir): F&B hari ini.
        $foodToday = PosTransaction::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->whereHas('details', fn ($q) => $q->whereHas('product', fn ($p) => $p->whereIn('category', self::FOOD_CATEGORIES)))
            ->count();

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
            'role_label' => $role === User::ROLE_KASIR_MAKANAN ? 'Kasir Makanan' : 'Kasir Utama',
            'queue_number' => $queueNumber,
            'items' => $items,
            'food_today' => $foodToday,
            'online_today' => $onlineToday,
            'online_waiting' => $onlineWaiting,
            'offline_today' => $offlineToday,
            'generated_at' => now('Asia/Jakarta')->format('H:i:s'),
        ]);
    }
}
