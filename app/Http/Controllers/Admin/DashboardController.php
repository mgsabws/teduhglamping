<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $pendingVerification = Reservation::where('status', 'waiting_verification')->count();
        $todayStartUtc = now('Asia/Jakarta')->startOfDay()->utc();
        $todayEndUtc = now('Asia/Jakarta')->endOfDay()->utc();
        $todayReservations = Reservation::whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->count();

        $stats = [
            [
                'label' => 'Total Reservasi',
                'value' => Reservation::count(),
                'icon' => '📋',
                'gradient' => 'from-emerald-100 to-emerald-50',
                'ring' => 'ring-emerald-200/60',
                'bar' => 'from-emerald-400 to-teal-400',
                'note' => $todayReservations > 0 ? $todayReservations.' reservasi baru hari ini' : 'Belum ada reservasi hari ini',
                'noteColor' => $todayReservations > 0 ? 'text-emerald-600' : 'text-gray-400',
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

        return view('admin.dashboard', compact('stats', 'offlineMethods', 'pendingVerification', 'reviewStats', 'latestReviews'));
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

        $onlineTotal = array_sum($onlineRevenue);
        $offlineTotal = array_sum($offlineRevenue);

        return response()->json([
            'days' => $days,
            'labels' => $labels,
            'visitors' => $visitors,
            'online_revenue' => $onlineRevenue,
            'offline_revenue' => $offlineRevenue,
            'sales' => $sales,
            'offline_by_cashier' => $offlineByCashier,
            'offline_by_method' => array_values($offlineByMethod),
            'totals' => [
                'visitors' => array_sum($visitors),
                'online_revenue' => $onlineTotal,
                'offline_revenue' => $offlineTotal,
                'total_revenue' => $onlineTotal + $offlineTotal,
                'sales' => array_sum($sales),
            ],
        ]);
    }
}
