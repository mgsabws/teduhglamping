<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\Payment;
use App\Models\PosTransaction;
use App\Models\PosTransactionDetail;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $pendingVerification = Reservation::where('status', 'waiting_verification')->count();
        $todayStartUtc = now('Asia/Jakarta')->startOfDay()->utc();
        $todayEndUtc = now('Asia/Jakarta')->endOfDay()->utc();
        $todayReservations = Reservation::whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->count();

        // Tiket walk-in gerbang hari ini (jumlah agregat saja — tanpa data
        // pribadi; void soft-delete otomatis tercuci).
        $walkinToday = (int) PosTransactionDetail::query()
            ->whereHas('product', fn ($q) => $q->where('category', 'tiket_masuk'))
            ->whereHas('transaction', fn ($q) => $q->whereBetween('created_at', [$todayStartUtc, $todayEndUtc]))
            ->sum('quantity');

        $stats = [
            [
                'label' => 'Total Reservasi',
                'value' => Reservation::count(),
                'icon' => '📋',
                'gradient' => 'from-emerald-100 to-emerald-50',
                'ring' => 'ring-emerald-200/60',
                'bar' => 'from-emerald-400 to-teal-400',
                'note' => ($todayReservations > 0 ? $todayReservations.' reservasi baru hari ini' : 'Belum ada reservasi hari ini')
                    .($walkinToday > 0 ? ' · '.$walkinToday.' tiket walk-in' : ''),
                'noteColor' => $todayReservations > 0 || $walkinToday > 0 ? 'text-emerald-600' : 'text-gray-400',
            ],
            [
                'label' => 'Menunggu Verifikasi',
                'value' => $pendingVerification,
                'icon' => '⏳',
                'gradient' => 'from-amber-100 to-amber-50',
                'ring' => 'ring-amber-200/60',
                'bar' => 'from-amber-400 to-orange-400',
                'note' => $pendingVerification > 0 ? 'Perlu tindakan segera' : 'Semua sudah diverifikasi',
                'noteColor' => $pendingVerification > 0 ? 'text-amber-600' : 'text-emerald-600',
            ],
            [
                'label' => 'Unit Sewa',
                'value' => Unit::count(),
                'icon' => '🏕️',
                'gradient' => 'from-teal-100 to-cyan-50',
                'ring' => 'ring-teal-200/60',
                'bar' => 'from-teal-400 to-cyan-400',
                'note' => 'Unit terdaftar & siap dikelola',
                'noteColor' => 'text-teal-600',
            ],
            [
                'label' => 'Pengguna Terdaftar',
                'value' => User::count(),
                'icon' => '👥',
                'gradient' => 'from-indigo-100 to-violet-50',
                'ring' => 'ring-indigo-200/60',
                'bar' => 'from-indigo-400 to-violet-400',
                'note' => 'Akun pengguna aktif di sistem',
                'noteColor' => 'text-indigo-500',
            ],
        ];

        $offlineMethods = [
            ['key' => 'cash', 'label' => 'Tunai', 'icon' => '💵', 'text' => 'text-emerald-700', 'bar' => 'bg-emerald-500'],
            ['key' => 'qris', 'label' => 'QRIS', 'icon' => '📱', 'text' => 'text-blue-700', 'bar' => 'bg-blue-500'],
            ['key' => 'transfer', 'label' => 'Transfer', 'icon' => '🏦', 'text' => 'text-indigo-700', 'bar' => 'bg-indigo-500'],
        ];

        // Ulasan tamu pasca kunjungan (satu per reservasi).
        $reviewStats = Review::query()
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();
        $latestReviews = Review::query()
            ->with('reservation.visitor')
            ->latest('created_at')
            ->limit(3)
            ->get();

        // Target pendapatan bulan berjalan: realisasi = pemasukan online
        // terverifikasi + transaksi POS (semua dalam bulan ini, WIB).
        $monthStartUtc = Carbon::now('Asia/Jakarta')->startOfMonth()->utc();
        $monthEndUtc = Carbon::now('Asia/Jakarta')->endOfMonth()->utc();

        $onlineRevenue = (float) Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->where('payments.status', 'verified')
            ->whereBetween('payments.verified_at', [$monthStartUtc, $monthEndUtc])
            ->sum('reservations.total_price');

        $posRevenue = (float) PosTransaction::query()
            ->whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->sum('total_amount');

        $monthlyRevenue = $onlineRevenue + $posRevenue;
        $monthlyTarget = Setting::monthlyRevenueTarget();
        $targetProgress = $monthlyTarget > 0
            ? (int) min(100, round($monthlyRevenue / $monthlyTarget * 100))
            : 0;

        // Tren okupansi 6 bulan (glamping+aula) untuk grafik dasbor — cache
        // 1 jam per bulan (tren, bukan angka realtime; okupansi presisi ada
        // di halaman Okupansi).
        $occupancyTrend = $this->buildOccupancyTrend();

        // Ringkasan tracker kamar glamping (merah/kuning/hijau) — sama dengan
        // halaman Okupansi, ditampilkan sekilas di dasbor.
        $tracker = app(AvailabilityService::class)->glampingSlotTracker();

        // Statistik CMS sekilas + pintu kelola konten di dasbor admin.
        $cmsStats = [
            'articles' => Article::query()->count(),
            'published' => Article::query()->where('is_published', true)->count(),
            'gallery' => GalleryItem::query()->count(),
        ];

        return view('admin.dashboard', compact(
            'stats', 'offlineMethods', 'pendingVerification', 'reviewStats', 'latestReviews',
            'monthlyRevenue', 'monthlyTarget', 'targetProgress', 'occupancyTrend', 'tracker', 'cmsStats',
        ));
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    private function buildOccupancyTrend(): array
    {
        $trend = [];
        $cursor = Carbon::now('Asia/Jakarta')->startOfMonth()->subMonths(5);

        for ($i = 0; $i < 6; $i++) {
            $month = $cursor->copy()->addMonths($i);
            $key = 'occupancy_trend:'.$month->format('Y-m');

            $trend[] = [
                'label' => $month->translatedFormat('M Y'),
                'value' => Cache::remember($key, 3600, fn () => $this->monthlyOccupancyPercent($month)),
            ];
        }

        return $trend;
    }

    private function monthlyOccupancyPercent(Carbon $month): int
    {
        $result = app(AvailabilityService::class)->dailyRemainingByType($month, $month->daysInMonth);
        $totals = $result['totals'];
        $capacityPerDay = (int) ($totals['glamping'] ?? 0) + (int) ($totals['aula'] ?? 0);

        if ($capacityPerDay <= 0 || $month->daysInMonth <= 0) {
            return 0;
        }

        $occupiedDaySlots = 0;
        foreach ($result['days'] as $day) {
            foreach (['glamping', 'aula'] as $type) {
                $stock = (int) ($totals[$type] ?? 0);
                $remaining = (int) ($day[$type] ?? $stock);
                $occupiedDaySlots += max(0, $stock - $remaining);
            }
        }

        return (int) min(100, round($occupiedDaySlots / ($capacityPerDay * $month->daysInMonth) * 100));
    }

    /**
     * Atur/hapus target pendapatan bulanan (Setting monthly_revenue_target).
     * Target kosong/nol = hapus.
     */
    public function updateTarget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target' => ['nullable', 'numeric', 'min:0', 'max:100000000000'],
        ], [
            'target.numeric' => 'Target harus berupa angka (Rupiah).',
            'target.max' => 'Target terlalu besar.',
        ]);

        $target = (float) ($validated['target'] ?? 0);
        Setting::set('monthly_revenue_target', $target > 0 ? (string) $target : '0');

        AuditLogger::log(
            'setting.target_updated',
            $target > 0
                ? 'Target pendapatan bulanan diatur: Rp '.number_format($target, 0, ',', '.')
                : 'Target pendapatan bulanan dihapus.',
            null,
            ['target' => $target],
            $request,
        );

        return response()->json([
            'success' => true,
            'message' => $target > 0
                ? 'Target tersimpan: Rp '.number_format($target, 0, ',', '.').' per bulan.'
                : 'Target dihapus.',
            'target' => $target,
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);
        if ($days < 7) {
            $days = 7;
        }
        if ($days > 90) {
            $days = 90;
        }

        $startJakarta = now('Asia/Jakarta')->subDays($days - 1)->startOfDay();
        $startUtc = $startJakarta->copy()->utc();
        $endUtc = now('Asia/Jakarta')->endOfDay()->utc();

        $reservations = Reservation::whereBetween('created_at', [$startUtc, $endUtc])->get(['created_at', 'total_price', 'status']);
        $posTransactions = PosTransaction::with('user:id,name,role')
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->get(['id', 'created_at', 'total_amount', 'user_id', 'payment_method']);

        $labels = [];
        $visitors = array_fill(0, $days, 0);
        $onlineRevenue = array_fill(0, $days, 0);
        $offlineRevenue = array_fill(0, $days, 0);
        $sales = array_fill(0, $days, 0);

        for ($i = 0; $i < $days; $i++) {
            $labels[] = $startJakarta->copy()->addDays($i)->format('d M');
        }

        foreach ($reservations as $reservation) {
            $createdJakarta = $reservation->created_at?->copy()->timezone('Asia/Jakarta')->startOfDay();
            if ($createdJakarta === null) {
                continue;
            }

            $index = (int) $startJakarta->diffInDays($createdJakarta, false);
            if ($index < 0 || $index >= $days) {
                continue;
            }

            $visitors[$index]++;
            if (in_array($reservation->status, Reservation::PAID_STATUSES, true)) {
                $sales[$index]++;
                $onlineRevenue[$index] += (float) $reservation->total_price;
            }
        }

        $offlineByCashier = [];
        $offlineByMethod = [
            'cash' => ['method' => 'cash', 'label' => 'Tunai', 'transactions' => 0, 'total_amount' => 0.0],
            'qris' => ['method' => 'qris', 'label' => 'QRIS', 'transactions' => 0, 'total_amount' => 0.0],
            'transfer' => ['method' => 'transfer', 'label' => 'Transfer', 'transactions' => 0, 'total_amount' => 0.0],
        ];

        foreach ($posTransactions as $transaction) {
            $createdJakarta = $transaction->created_at?->copy()->timezone('Asia/Jakarta')->startOfDay();
            if ($createdJakarta === null) {
                continue;
            }

            $index = (int) $startJakarta->diffInDays($createdJakarta, false);
            if ($index < 0 || $index >= $days) {
                continue;
            }

            $amount = (float) $transaction->total_amount;
            $offlineRevenue[$index] += $amount;
            $sales[$index]++;

            $method = $transaction->payment_method ?: 'other';
            if (! isset($offlineByMethod[$method])) {
                $offlineByMethod[$method] = ['method' => $method, 'label' => strtoupper($method), 'transactions' => 0, 'total_amount' => 0.0];
            }
            $offlineByMethod[$method]['transactions']++;
            $offlineByMethod[$method]['total_amount'] += $amount;

            $key = (string) $transaction->user_id;
            if (! isset($offlineByCashier[$key])) {
                $offlineByCashier[$key] = [
                    'user_id' => $transaction->user_id,
                    'name' => $transaction->user?->name ?? 'Kasir #'.$transaction->user_id,
                    'role' => $transaction->user?->role ?? '-',
                    'transactions' => 0,
                    'total_amount' => 0.0,
                ];
            }
            $offlineByCashier[$key]['transactions']++;
            $offlineByCashier[$key]['total_amount'] += $amount;
        }

        $offlineByCashier = array_values($offlineByCashier);
        usort($offlineByCashier, fn ($a, $b) => $b['total_amount'] <=> $a['total_amount']);

        // Tiket walk-in gerbang (dijual petugas check-in/kasir, otomatis
        // ter-scan, tanpa nama/HP) — SERI TERPISAH dari tamu online agar
        // grafik bisa membedakan keduanya; totals.visitors tetap gabungan.
        // Qty agregat per transaksi; void (soft delete) tercuci whereHas.
        $walkinVisitors = array_fill(0, $days, 0);
        $walkinIndexByTx = [];
        foreach ($posTransactions as $transaction) {
            $createdJakarta = $transaction->created_at?->copy()->timezone('Asia/Jakarta')->startOfDay();
            if ($createdJakarta === null) {
                continue;
            }
            $index = (int) $startJakarta->diffInDays($createdJakarta, false);
            if ($index >= 0 && $index < $days) {
                $walkinIndexByTx[$transaction->id] = $index;
            }
        }

        if ($walkinIndexByTx !== []) {
            $walkinQty = PosTransactionDetail::query()
                ->whereHas('product', fn ($q) => $q->where('category', 'tiket_masuk'))
                ->whereIn('pos_transaction_id', array_keys($walkinIndexByTx))
                ->get(['pos_transaction_id', 'quantity']);

            foreach ($walkinQty as $detail) {
                $walkinVisitors[$walkinIndexByTx[$detail->pos_transaction_id]] += (int) $detail->quantity;
            }
        }

        $onlineTotal = array_sum($onlineRevenue);
        $offlineTotal = array_sum($offlineRevenue);

        return response()->json([
            'days' => $days,
            'labels' => $labels,
            'visitors' => $visitors,
            'walkin' => $walkinVisitors,
            'online_revenue' => $onlineRevenue,
            'offline_revenue' => $offlineRevenue,
            'sales' => $sales,
            'offline_by_cashier' => $offlineByCashier,
            'offline_by_method' => array_values($offlineByMethod),
            'totals' => [
                'visitors' => array_sum($visitors) + array_sum($walkinVisitors),
                'walkin' => array_sum($walkinVisitors),
                'online_revenue' => $onlineTotal,
                'offline_revenue' => $offlineTotal,
                'total_revenue' => $onlineTotal + $offlineTotal,
                'sales' => array_sum($sales),
            ],
        ]);
    }
}
