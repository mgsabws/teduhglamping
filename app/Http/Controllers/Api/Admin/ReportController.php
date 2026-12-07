<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Unified revenue report combining online reservations and POS transactions.
     *
     * Query params: from, to (YYYY-MM-DD, default: bulan berjalan).
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $validated['from'] ?? now('Asia/Jakarta')->subDays(29)->toDateString();
        $to = $validated['to'] ?? now('Asia/Jakarta')->toDateString();
        $paidStatuses = Reservation::PAID_STATUSES;
        $startAt = Carbon::parse($from.' 00:00:00', 'Asia/Jakarta')->utc();
        $endAt = Carbon::parse($to.' 23:59:59', 'Asia/Jakarta')->utc();

        $reservations = Reservation::query()
            ->with(['visitor', 'unit', 'payment'])
            ->whereIn('status', $paidStatuses)
            ->whereBetween('created_at', [$startAt, $endAt])
            ->latest('created_at')
            ->get();

        $posTransactions = PosTransaction::query()
            ->with(['user', 'details.product', 'details.unit'])
            ->whereBetween('created_at', [$startAt, $endAt])
            ->latest()
            ->get();

        $onlineRevenue = (float) $reservations->sum('total_price');
        $offlineRevenue = (float) $posTransactions->sum('total_amount');

        $transactions = collect()
            ->merge($reservations->map(function (Reservation $reservation): array {
                $payment = $reservation->payment;
                $method = $payment?->payment_type ?: ($payment?->method === 'gateway' ? ($payment?->provider ?: 'gateway') : 'transfer');

                return [
                    'source' => 'online',
                    'reference' => $reservation->order_code,
                    'transaction_number' => $payment?->transaction_number,
                    'gateway_transaction_number' => $payment?->provider_transaction_id,
                    'customer' => $reservation->visitor?->name,
                    'description' => $reservation->unit?->name ?? 'Tiket Masuk',
                    'method' => $method,
                    'payment_type' => $payment?->payment_type,
                    'provider' => $payment?->provider,
                    'provider_ref' => $payment?->provider_order_id,
                    'payment_status' => $payment?->status,
                    'amount' => (float) $reservation->total_price,
                    'date' => $reservation->created_at?->copy()->timezone('Asia/Jakarta')->toDateString(),
                    'can_void' => $payment?->provider === null && $payment?->method !== 'gateway',
                ];
            }))
            ->merge($posTransactions->map(fn (PosTransaction $transaction): array => [
                'source' => 'pos',
                'reference' => 'POS-'.str_pad((string) $transaction->id, 5, '0', STR_PAD_LEFT),
                'transaction_number' => 'POS-'.str_pad((string) $transaction->id, 5, '0', STR_PAD_LEFT),
                'gateway_transaction_number' => null,
                'customer' => $transaction->user?->name ?? 'Kasir',
                'description' => $transaction->details->map(fn ($detail) => $detail->quantity.'× '.($detail->product?->name ?? $detail->unit?->name))->implode(', '),
                'method' => $transaction->payment_method,
                'payment_type' => null,
                'provider' => null,
                'provider_ref' => null,
                'payment_status' => 'paid',
                'amount' => (float) $transaction->total_amount,
                'date' => $transaction->created_at?->copy()->timezone('Asia/Jakarta')->toDateString(),
                'can_void' => true,
            ]))
            ->sortByDesc('date')
            ->values()
            ->all();

        $start = Carbon::parse($from, 'Asia/Jakarta')->startOfDay();
        $end = Carbon::parse($to, 'Asia/Jakarta')->startOfDay();
        $days = max(1, $start->diffInDays($end) + 1);
        $labels = [];
        $dailyOnline = array_fill(0, $days, 0.0);
        $dailyOffline = array_fill(0, $days, 0.0);

        for ($i = 0; $i < $days; $i++) {
            $labels[] = $start->copy()->addDays($i)->format('d M');
        }

        foreach ($reservations as $reservation) {
            $date = $reservation->created_at?->copy()->timezone('Asia/Jakarta')->startOfDay();
            if (! $date) {
                continue;
            }
            $index = $start->diffInDays($date);
            if ($index >= 0 && $index < $days) {
                $dailyOnline[$index] += (float) $reservation->total_price;
            }
        }

        $offlineByMethod = [
            'cash' => ['method' => 'cash', 'label' => 'Tunai', 'transactions' => 0, 'total_amount' => 0.0],
            'qris' => ['method' => 'qris', 'label' => 'QRIS', 'transactions' => 0, 'total_amount' => 0.0],
            'transfer' => ['method' => 'transfer', 'label' => 'Transfer', 'transactions' => 0, 'total_amount' => 0.0],
        ];
        $offlineByCashier = [];

        foreach ($posTransactions as $transaction) {
            $date = $transaction->created_at?->copy()->timezone('Asia/Jakarta')->toDateString();
            if ($date) {
                $index = (int) $start->diffInDays(Carbon::parse($date, 'Asia/Jakarta'));
                if ($index >= 0 && $index < $days) {
                    $dailyOffline[$index] += (float) $transaction->total_amount;
                }
            }

            $method = $transaction->payment_method ?: 'other';
            if (! isset($offlineByMethod[$method])) {
                $offlineByMethod[$method] = ['method' => $method, 'label' => strtoupper($method), 'transactions' => 0, 'total_amount' => 0.0];
            }
            $offlineByMethod[$method]['transactions']++;
            $offlineByMethod[$method]['total_amount'] += (float) $transaction->total_amount;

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
            $offlineByCashier[$key]['total_amount'] += (float) $transaction->total_amount;
        }

        $offlineByCashier = array_values($offlineByCashier);
        usort($offlineByCashier, fn ($a, $b) => $b['total_amount'] <=> $a['total_amount']);

        // Rekonsiliasi keuangan: aliran dana per kanal dalam periode.
        // Turunan dari koleksi yang sudah dimuat (tanpa query tambahan).
        $mdrRate = (float) Setting::get('midtrans_mdr_rate', '0.7');
        $midtransRows = $reservations->filter(fn (Reservation $r): bool => $r->payment?->provider === 'midtrans');
        $manualRows = $reservations->filter(fn (Reservation $r): bool => $r->payment?->provider === null && $r->payment?->method === 'manual_transfer');
        $otherRows = $reservations->reject(fn (Reservation $r): bool => $midtransRows->contains($r) || $manualRows->contains($r));

        $midtransAmount = (float) $midtransRows->sum('total_price');
        $manualAmount = (float) $manualRows->sum('total_price');
        $otherAmount = (float) $otherRows->sum('total_price');
        $estimatedFee = round($midtransAmount * $mdrRate / 100);

        $reconciliation = [
            'online' => [
                'midtrans' => [
                    'label' => 'Midtrans (OTomatis)',
                    'transactions' => $midtransRows->count(),
                    'total_amount' => $midtransAmount,
                    'estimated_fee_rate' => $mdrRate,
                    'estimated_fee' => $estimatedFee,
                    'estimated_net' => $midtransAmount - $estimatedFee,
                ],
                'manual' => [
                    'label' => 'Transfer Manual (verifikasi admin)',
                    'transactions' => $manualRows->count(),
                    'total_amount' => $manualAmount,
                ],
                'other' => [
                    'label' => 'Lainnya',
                    'transactions' => $otherRows->count(),
                    'total_amount' => $otherAmount,
                ],
                'total' => $onlineRevenue,
            ],
            'pos' => [
                'transactions' => $posTransactions->count(),
                'total_amount' => $offlineRevenue,
                'by_method' => array_values($offlineByMethod),
            ],
            'grand_total' => $onlineRevenue + $offlineRevenue,
        ];

        return response()->json([
            'from' => $from,
            'to' => $to,
            'summary' => [
                'online_revenue' => $onlineRevenue,
                'offline_revenue' => $offlineRevenue,
                'total_revenue' => $onlineRevenue + $offlineRevenue,
                'online_transactions' => $reservations->count(),
                'pos_transactions' => $posTransactions->count(),
                'total_transactions' => $reservations->count() + $posTransactions->count(),
            ],
            'reconciliation' => $reconciliation,
            'daily' => [
                'labels' => $labels,
                'online_revenue' => $dailyOnline,
                'offline_revenue' => $dailyOffline,
            ],
            'offline_by_method' => array_values($offlineByMethod),
            'offline_by_cashier' => $offlineByCashier,
            'transactions' => $transactions,
        ]);
    }
}
