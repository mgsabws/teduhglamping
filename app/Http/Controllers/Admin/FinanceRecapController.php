<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SanitizesCsv;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\FinanceSummaryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap Keuangan Bulanan — agregat penerimaan (online verified + POS per
 * metode), pengeluaran per kategori, dan NETO untuk satu bulan WIB.
 * Siap export CSV / cetak untuk pertanggungjawaban BUMDes (LPJ desa).
 * Angka dari FinanceSummaryService — sumber sama dengan halaman Pengeluaran.
 */
class FinanceRecapController extends Controller
{
    use SanitizesCsv;

    private const METHOD_LABELS = [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
    ];

    public function __construct(private readonly FinanceSummaryService $finance) {}

    public function index(Request $request): View
    {
        [$month, $start] = $this->resolveMonth($request);

        return view('admin.finance.monthly', [
            'month' => $month,
            'summary' => $this->finance->forMonth($month),
            'previousMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $start->copy()->addMonth()->format('Y-m'),
            'monthLabel' => $start->translatedFormat('F Y'),
            'methodLabels' => self::METHOD_LABELS,
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$month, $start] = $this->resolveMonth($request);
        $summary = $this->finance->forMonth($month);
        $monthLabel = $start->translatedFormat('F Y');

        $rows = [
            ["REKAP KEUANGAN BUMDes WISATA TEDUH — {$monthLabel}", '', ''],
            ['Bulan (WIB)', $month, ''],
            [],
            ['KOMPONEN', 'JUMLAH', 'NOMINAL (Rp)'],
            ['Pemasukan online terverifikasi', (string) $summary['online']['count'], number_format($summary['online']['total'], 2, ',', '')],
        ];

        foreach ($summary['offline']['by_method'] as $method => $agg) {
            $rows[] = ['POS '.(self::METHOD_LABELS[$method] ?? strtoupper((string) $method)), (string) $agg['count'], number_format($agg['total'], 2, ',', '')];
        }

        $rows[] = ['TOTAL PENERIMAAN', (string) ($summary['online']['count'] + $summary['offline']['count']), number_format($summary['penerimaan'], 2, ',', '')];
        $rows[] = [];
        $rows[] = ['PENGELUARAN PER KATEGORI', 'JUMLAH', 'NOMINAL (Rp)'];

        foreach ($summary['expenses']['by_category'] as $category => $agg) {
            $rows[] = [
                Expense::CATEGORIES[$category] ?? $category,
                (string) $agg['count'],
                number_format($agg['total'], 2, ',', ''),
            ];
        }

        $rows[] = ['TOTAL PENGELUARAN', (string) $summary['expenses']['count'], number_format($summary['expenses']['total'], 2, ',', '')];
        $rows[] = [];
        $rows[] = ['NETO (PENERIMAAN − PENGELUARAN)', '', number_format($summary['neto'], 2, ',', '')];

        $callback = function () use ($rows): void {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            fwrite($file, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"rekap-keuangan-{$month}.csv\"",
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon}
     */
    private function resolveMonth(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ], [
            'month.date_format' => 'Format bulan harus YYYY-MM (contoh: 2026-12).',
        ]);

        $month = $validated['month'] ?? now('Asia/Jakarta')->format('Y-m');

        return [$month, Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth()];
    }
}
