<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosTransaction;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * JSON endpoint untuk dashboard laporan (Alpine.js fetch)
     */
    public function data(Request $request)
    {
        $from = $request->input('from', now('Asia/Jakarta')->subDays(29)->toDateString());
        $to = $request->input('to', now('Asia/Jakarta')->toDateString());
        $startAt = Carbon::parse($from.' 00:00:00', 'Asia/Jakarta')->utc();
        $endAt = Carbon::parse($to.' 23:59:59', 'Asia/Jakarta')->utc();

        $reservations = Reservation::whereIn('status', Reservation::PAID_STATUSES)
            ->whereBetween('created_at', [$startAt, $endAt]);

        $posTotal = PosTransaction::whereBetween('created_at', [$startAt, $endAt])
            ->sum('total_amount');

        $daily = Reservation::query()
            ->whereIn('status', Reservation::PAID_STATUSES)
            ->whereBetween('created_at', [$startAt, $endAt])
            ->get(['created_at', 'total_price'])
            ->groupBy(fn (Reservation $reservation): string => $reservation->created_at->copy()->timezone('Asia/Jakarta')->toDateString())
            ->map(fn ($group, string $date): array => [
                'date' => $date,
                'count' => $group->count(),
                'revenue' => (float) $group->sum('total_price'),
            ])
            ->sortBy('date')
            ->values();

        return response()->json([
            'total_reservations' => $reservations->count(),
            'confirmed' => $reservations->clone()->whereIn('status', ['confirmed'])->count(),
            'pos_transactions' => PosTransaction::whereBetween('created_at', [$startAt, $endAt])->count(),
            'total_revenue' => (float) $reservations->sum('total_price') + (float) $posTotal,
            'daily' => $daily,
        ]);
    }
}
