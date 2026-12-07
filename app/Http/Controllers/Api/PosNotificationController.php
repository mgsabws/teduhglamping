<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;

class PosNotificationController extends Controller
{
    /** @var list<string> */
    private const PREPARE_CATEGORIES = ['makanan', 'minuman', 'souvenir', 'produk_umkm'];

    /**
     * Pesanan yang perlu disiapkan (status paid/confirmed) —
     * untuk notifikasi kasir (kasir & kasir_makanan) di navbar
     * halaman POS. Main cashier → pesanannya adalah unit;
     * kasir makanan → pesanannya adalah produk tambahan.
     *
     * Notifikasi hilang ketika kasir sudah bilang selesai
     * (pos_prepared_at / pos_taken_at terisi), atau otomatis
     * konsumen sudah berada di tanggal check-in (check_in_date <= hari ini).
     */
    public function index(): JsonResponse
    {
        $role = auth()->user()?->role ?? '';
        $today = now('Asia/Jakarta')->toDateString();

        // Produk yang memicu notifikasi: makanan, minuman, souvenir, produk UMKM.
        // Tiket masuk tidak dipicu — petugas check-in menjual tiket di luar.
        $prepareProductIds = Product::query()
            ->whereIn('category', self::PREPARE_CATEGORIES)
            ->pluck('id');

        $query = Reservation::query()
            ->whereIn('status', Reservation::PAID_STATUSES)
            ->whereNull('pos_prepared_at')
            ->whereNull('pos_taken_at')
            ->whereDate('check_in_date', '>', $today)
            ->where(function ($q) use ($prepareProductIds, $role): void {
                $q->whereHas('addons', fn ($a) => $a->whereIn('product_id', $prepareProductIds));
                if ($role !== 'kasir_makanan') {
                    $q->orWhereHas('unit');
                }
            })
            ->with(['unit', 'addons.product'])
            ->latest();

        $items = $query->take(50)->get()->map(fn (Reservation $reservation): array => [
            'id' => $reservation->id,
            'order_code' => $reservation->order_code,
            'date' => $reservation->check_in_date?->toDateString(),
            'time' => $reservation->check_in_time ? substr($reservation->check_in_time, 0, 5) : null,
            'status' => $reservation->status,
            'unit_name' => $role === 'kasir_makanan' ? null : $reservation->unit?->name,
            'products' => $reservation->addons->map(fn ($addon): array => [
                'name' => $addon->product?->name ?? 'Produk #'.$addon->product_id,
                'quantity' => (int) $addon->quantity,
            ])->values(),
            'created_at_human' => $reservation->created_at?->diffForHumans(),
        ]);

        return response()->json([
            'count' => $items->count(),
            'latest' => $items->values(),
        ]);
    }

    /**
     * Kasir menandai produk sudah disiapkan → notifikasi hilang.
     */
    public function done(Reservation $reservation): JsonResponse
    {
        $this->authorizeAction($reservation);

        if ($reservation->pos_prepared_at === null) {
            $reservation->pos_prepared_at = now();
            $reservation->save();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Fitur "Pesanan sudah diambil" — notifikasi hilang.
     */
    public function taken(Reservation $reservation): JsonResponse
    {
        $this->authorizeAction($reservation);

        if ($reservation->pos_taken_at === null) {
            $reservation->pos_taken_at = now();
            $reservation->save();
        }

        return response()->json(['success' => true]);
    }

    protected function authorizeAction(Reservation $reservation): void
    {
        $role = auth()->user()?->role ?? '';

        if (! in_array($role, ['kasir', 'kasir_makanan'], true)) {
            abort(403, 'Akses ditolak.');
        }

        if (! in_array($reservation->status, Reservation::PAID_STATUSES, true)) {
            abort(409, 'Status pesanan tidak valid untuk ditandai.');
        }

        if ($role === 'kasir_makanan') {
            $hasPreparableAddon = $reservation->addons()
                ->whereHas('product', fn ($q) => $q->whereIn('category', self::PREPARE_CATEGORIES))
                ->exists();

            if (! $hasPreparableAddon) {
                abort(403, 'Pesanan ini tidak memuat produk untuk kasir makanan.');
            }
        }
    }
}
