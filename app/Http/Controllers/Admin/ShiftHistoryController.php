<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SanitizesCsv;
use App\Http\Controllers\Controller;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShiftHistoryController extends Controller
{
    use SanitizesCsv;

    /**
     * Riwayat buka/tutup kas semua kasir — termasuk selisih (variance) per
     * shift untuk telusuran audit. cash_sales dsb. disimpan saat tutup
     * (tanpa N+1). Didukung filter periode/kasir/status + export CSV.
     */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $base = $this->filteredQuery($filters);

        $shifts = (clone $base)
            ->with('user')
            ->orderByDesc('opened_at')
            ->paginate(20)
            ->withQueryString();

        $summary = (clone $base)
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN closed_at IS NULL THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN variance IS NOT NULL AND variance <> 0 THEN 1 ELSE 0 END) as mismatched,
                COALESCE(SUM(variance), 0) as variance_sum
            ')
            ->first();

        // Opsi filter kasir: hanya user yang pernah punya shift.
        $cashiers = User::query()
            ->whereIn('id', PosShift::query()->select('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.shifts.index', compact('shifts', 'summary', 'cashiers', 'filters'));
    }

    /**
     * Detail satu shift untuk telusuran audit: transaksi kasir dalam rentang
     * shift (dibuka..ditutup). Transaksi SETELAH shift ditutup milik shift
     * berikutnya dan sengaja dikecualikan — kalkulasi variance harus cocok
     * persis dengan yang tercatat saat tutup.
     */
    public function show(PosShift $shift): View
    {
        $shift->load('user');

        $endAt = $shift->closed_at ?? Carbon::now();

        $transactions = PosTransaction::query()
            ->with(['details.product', 'details.unit'])
            ->where('user_id', $shift->user_id)
            ->where('created_at', '>=', $shift->opened_at)
            ->where('created_at', '<=', $endAt)
            ->orderBy('created_at')
            ->get();

        $byMethod = $transactions
            ->groupBy('payment_method')
            ->map(fn ($group): array => [
                'count' => $group->count(),
                'amount' => (float) $group->sum('total_amount'),
            ]);

        $cashSales = (float) ($byMethod['cash']['amount'] ?? 0);

        // Untuk shift aktif: expected dihitung live; closed: nilai tersimpan.
        $expectedCash = $shift->closed_at !== null
            ? (float) $shift->expected_cash
            : (float) $shift->opening_cash + $cashSales;

        $transactionCount = $transactions->count();
        $transactionTotal = (float) $transactions->sum('total_amount');

        return view('admin.shifts.show', compact(
            'shift', 'transactions', 'byMethod', 'cashSales',
            'expectedCash', 'transactionCount', 'transactionTotal', 'endAt',
        ));
    }

    /**
     * Export riwayat shift terfilter sebagai CSV (audit trail portabel).
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        $shifts = $this->filteredQuery($filters)
            ->with('user')
            ->orderByDesc('opened_at')
            ->limit(2000)
            ->get();

        $rows = $shifts->map(fn (PosShift $s): array => [
            $this->sanitizeCsvCell($s->opened_at?->format('d/m/Y H:i') ?? '-'),
            $this->sanitizeCsvCell($s->closed_at?->format('d/m/Y H:i') ?? 'AKTIF'),
            $this->sanitizeCsvCell((string) ($s->user?->name ?? '-')),
            $this->sanitizeCsvCell($s->closed_at !== null ? 'TUTUP' : 'AKTIF'),
            $this->sanitizeCsvCell((string) $s->opening_cash),
            $s->cash_sales !== null ? (string) $s->cash_sales : '',
            $s->qris_sales !== null ? (string) $s->qris_sales : '',
            $s->transfer_sales !== null ? (string) $s->transfer_sales : '',
            $s->expected_cash !== null ? (string) $s->expected_cash : '',
            $s->closing_cash_actual !== null ? (string) $s->closing_cash_actual : '',
            $s->variance !== null ? (string) $s->variance : '',
            $this->sanitizeCsvCell((string) ($s->notes ?? '')),
        ])->all();

        $callback = function () use ($rows): void {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [
                'Dibuka', 'Ditutup', 'Kasir', 'Status', 'Modal Awal',
                'Tunai Masuk', 'QRIS', 'Transfer', 'Seharusnya',
                'Fisik', 'Selisih', 'Catatan',
            ]);

            foreach ($rows as $row) {
                fputcsv($file, $row);
            }

            fclose($file);
        };

        $from = $filters['from'] ?? 'semua';
        $to = $filters['to'] ?? now('Asia/Jakarta')->toDateString();

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"riwayat-shift_{$from}_sd_{$to}.csv\"",
        ]);
    }

    /**
     * Validasi & normalize filter riwayat shift.
     *
     * @return array{from: ?string, to: ?string, user_id: ?int, status: string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', 'in:all,active,closed,mismatched'],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'user_id.exists' => 'Kasir tidak ditemukan.',
            'status.in' => 'Status filter tidak valid.',
        ]);

        return [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
            'status' => $validated['status'] ?? 'all',
        ];
    }

    /**
     * Query dasar terfilter (dipakai index/summary/export agar konsisten).
     * Periode berbasis jam buka shift dalam rentang WIB.
     *
     * @param  array{from: ?string, to: ?string, user_id: ?int, status: string}  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = PosShift::query();

        if ($filters['from'] !== null) {
            $query->where('opened_at', '>=', Carbon::parse($filters['from'].' 00:00:00', 'Asia/Jakarta')->utc());
        }

        if ($filters['to'] !== null) {
            $query->where('opened_at', '<=', Carbon::parse($filters['to'].' 23:59:59', 'Asia/Jakarta')->utc());
        }

        if ($filters['user_id'] !== null) {
            $query->where('user_id', $filters['user_id']);
        }

        match ($filters['status']) {
            'active' => $query->whereNull('closed_at'),
            'closed' => $query->whereNotNull('closed_at'),
            'mismatched' => $query->whereNotNull('variance')->where('variance', '<>', 0),
            default => null,
        };

        return $query;
    }
}
