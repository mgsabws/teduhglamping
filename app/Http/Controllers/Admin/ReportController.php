<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosTransaction;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * JSON endpoint untuk dashboard laporan (Alpine.js fetch)
     */
    public function data(Request $request)
    {
        $from = $request->input('from', now('Asia/Jakarta')->startOfMonth()->toDateString());
        $to = $request->input('to', now('Asia/Jakarta')->toDateString());
        $posStartAt = Carbon::parse($from.' 00:00:00', 'Asia/Jakarta')->utc();
        $posEndAt = Carbon::parse($to.' 23:59:59', 'Asia/Jakarta')->utc();

        $reservations = Reservation::whereIn('status', ['paid', 'confirmed'])
            ->whereBetween(DB::raw('DATE(check_in_date)'), [$from, $to]);

        $posTotal = PosTransaction::whereBetween('created_at', [$posStartAt, $posEndAt])
            ->sum('total_amount');

        // Per-hari
        $daily = Reservation::whereIn('status', ['paid', 'confirmed'])
            ->whereBetween(DB::raw('DATE(check_in_date)'), [$from, $to])
            ->selectRaw('DATE(check_in_date) as date, COUNT(*) as count, SUM(total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn ($r) => [
                'date' => $r->date,
                'count' => $r->count,
                'revenue' => $r->revenue,
            ]);

        return response()->json([
            'total_reservations' => $reservations->count(),
            'confirmed' => $reservations->clone()->whereIn('status', ['confirmed'])->count(),
            'pos_transactions' => PosTransaction::whereBetween('created_at', [$posStartAt, $posEndAt])->count(),
            'total_revenue' => (float) $reservations->sum('total_price') + (float) $posTotal,
            'daily' => $daily,
        ]);
    }
}
