<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosTransactionDetail;
use App\Models\Reservation;
use App\Models\Visitor;
use Illuminate\View\View;

class VisitorController extends Controller
{
    /**
     * Status reservasi yang dihitung sebagai kunjungan nyata & pengeluaran.
     *
     * @var list<string>
     */
    private const SPEND_STATUSES = ['paid', 'confirmed', 'checked_in', 'checked_out'];

    /**
     * CRM sederhana: daftar tamu dengan jumlah reservasi, total pengeluaran,
     * dan kunjungan terakhir — agregat dalam satu query grouped (anti N+1).
     */
    public function index(): View
    {
        $visitors = Visitor::query()
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $statsByVisitor = Reservation::query()
            ->whereIn('visitor_id', $visitors->pluck('id'))
            ->groupBy('visitor_id')
            ->selectRaw('visitor_id,
                COUNT(*) as bookings,
                SUM(CASE WHEN status IN ('.implode(',', array_map(fn ($s) => "'$s'", self::SPEND_STATUSES)).') THEN total_price ELSE 0 END) as spending,
                MAX(check_in_date) as last_visit')
            ->get()
            ->keyBy('visitor_id');

        $bookingTotals = Reservation::query()
            ->selectRaw('
                COUNT(*) as booking_count,
                SUM(CASE WHEN status IN ('.implode(',', array_map(fn ($s) => "'$s'", self::SPEND_STATUSES)).') THEN total_price ELSE 0 END) as spending
            ')
            ->first();

        $repeatVisitorCount = (int) Reservation::query()
            ->selectRaw('visitor_id, COUNT(*) as c')
            ->groupBy('visitor_id')
            ->having('c', '>', 1)
            ->get()
            ->count();

        // Tiket walk-in gerbang (dijual petugas check-in/kasir, otomatis
        // ter-scan, tanpa nama/HP): masuk data tamu SEBAGAI JUMLAH SAJA —
        // agregat qty produk tiket_masuk via POS. Transaksi void (soft
        // delete) otomatis tercuci oleh whereHas default.
        $walkinTotal = (int) PosTransactionDetail::query()
            ->whereHas('product', fn ($q) => $q->where('category', 'tiket_masuk'))
            ->sum('quantity');

        $todayStart = now('Asia/Jakarta')->startOfDay()->utc();
        $todayEnd = now('Asia/Jakarta')->endOfDay()->utc();
        $walkinToday = (int) PosTransactionDetail::query()
            ->whereHas('product', fn ($q) => $q->where('category', 'tiket_masuk'))
            ->whereHas('transaction', fn ($q) => $q->whereBetween('created_at', [$todayStart, $todayEnd]))
            ->sum('quantity');

        $totals = (object) [
            'visitor_count' => Visitor::query()->count(),
            'booking_count' => (int) ($bookingTotals->booking_count ?? 0),
            'spending' => (float) ($bookingTotals->spending ?? 0),
            'walkin_ticket_count' => $walkinTotal,
            'walkin_ticket_today' => $walkinToday,
        ];

        return view('admin.visitors.index', compact('visitors', 'statsByVisitor', 'totals', 'repeatVisitorCount'));
    }
}
