<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosShift;
use Illuminate\View\View;

class ShiftHistoryController extends Controller
{
    /**
     * Riwayat buka/tutup kas semua kasir — termasuk selisih (variance) per
     * shift untuk telusuran audit. cash_sales disimpan saat tutup (tanpa N+1).
     */
    public function index(): View
    {
        $shifts = PosShift::query()
            ->with('user')
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        $summary = PosShift::query()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN closed_at IS NULL THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN variance IS NOT NULL AND variance <> 0 THEN 1 ELSE 0 END) as mismatched,
                COALESCE(SUM(variance), 0) as variance_sum
            ')
            ->first();

        return view('admin.shifts.index', compact('shifts', 'summary'));
    }
}