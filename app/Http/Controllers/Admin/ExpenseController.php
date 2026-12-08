<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SanitizesCsv;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\AuditLogger;
use App\Services\FinanceSummaryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengeluaran BUMDes — pencatatan biaya (tanggal, kategori, nominal,
 * catatan) + saldo neto bulanan + export CSV. Pasangan penerimaan Buku
 * Kas Harian untuk arus kas & pertanggungjawaban.
 */
class ExpenseController extends Controller
{
    use SanitizesCsv;

    public function __construct(private readonly FinanceSummaryService $finance) {}

    public function index(Request $request): View
    {
        [$month, $start, $end] = $this->resolveMonth($request);

        $expenses = Expense::query()
            ->with('user:id,name')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $editing = null;
        if ($request->filled('edit')) {
            $editing = $expenses->firstWhere('id', (int) $request->integer('edit'));
        }

        return view('admin.expenses.index', [
            'month' => $month,
            'summary' => $this->finance->forMonth($month),
            'expenses' => $expenses,
            'editing' => $editing,
            'previousMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $start->copy()->addMonth()->format('Y-m'),
            'today' => now('Asia/Jakarta')->toDateString(),
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateExpense($request);

        $expense = Expense::create([
            'date' => $validated['date'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'note' => $validated['note'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        AuditLogger::log(
            'expense.created',
            'Pengeluaran dicatat: '.Expense::CATEGORIES[$validated['category']].' Rp '.number_format((float) $validated['amount'], 0, ',', ''),
            $expense,
            [
                'expense_id' => $expense->id,
                'date' => $validated['date'],
                'category' => $validated['category'],
                'amount' => (float) $validated['amount'],
                'note' => $validated['note'] ?? null,
            ],
            $request
        );

        return redirect()
            ->route('admin.keuangan.index', ['month' => Carbon::parse($validated['date'], 'Asia/Jakarta')->format('Y-m')])
            ->with('success', 'Pengeluaran tercatat.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $this->validateExpense($request);

        $before = ['date' => $expense->date?->toDateString(), 'category' => $expense->category, 'amount' => (float) $expense->amount, 'note' => $expense->note];

        $expense->update([
            'date' => $validated['date'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'note' => $validated['note'] ?? null,
        ]);

        AuditLogger::log(
            'expense.updated',
            'Pengeluaran diperbarui: #'.$expense->id.' ('.$before['category'].' Rp '.number_format($before['amount'], 0, ',', '.').')',
            $expense,
            ['expense_id' => $expense->id, 'before' => $before, 'after' => $validated],
            $request
        );

        return redirect()
            ->route('admin.keuangan.index', ['month' => Carbon::parse($validated['date'], 'Asia/Jakarta')->format('Y-m')])
            ->with('success', 'Pengeluaran diperbarui.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $snapshot = [
            'expense_id' => $expense->id,
            'date' => $expense->date?->toDateString(),
            'category' => $expense->category,
            'amount' => (float) $expense->amount,
            'note' => $expense->note,
        ];
        $month = $expense->date?->format('Y-m') ?? now('Asia/Jakarta')->format('Y-m');

        $expense->delete();

        AuditLogger::log(
            'expense.deleted',
            'Pengeluaran dihapus: '.$snapshot['category'].' Rp '.number_format($snapshot['amount'], 0, ',', ''),
            $expense,
            $snapshot,
            $request
        );

        return redirect()->route('admin.keuangan.index', ['month' => $month])->with('success', 'Pengeluaran dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        [$month, $start, $end] = $this->resolveMonth($request);
        $summary = $this->finance->forMonth($month);

        $expenses = Expense::query()
            ->with('user:id,name')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')
            ->get();

        $rows = [['TANGGAL', 'KATEGORI', 'NOMINAL (Rp)', 'CATATAN', 'DICATAT OLEH']];
        foreach ($expenses as $e) {
            $rows[] = [
                $e->date?->format('Y-m-d') ?? '-',
                Expense::CATEGORIES[$e->category] ?? $e->category,
                number_format((float) $e->amount, 2, ',', ''),
                $this->sanitizeCsvCell((string) ($e->note ?? '')),
                $this->sanitizeCsvCell((string) ($e->user?->name ?? '-')),
            ];
        }

        $monthLabel = Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');
        $rows[] = [];
        $rows[] = ["REKAP KEUANGAN BUMDes WISATA TEDUH — {$monthLabel}", '', '', '', ''];
        $rows[] = ['PEMASUKAN', 'JUMLAH', 'NOMINAL', '', ''];
        $rows[] = ['Pemasukan online terverifikasi', (string) $summary['online']['count'].' trx', number_format($summary['online']['total'], 2, ',', ''), '', ''];
        foreach ($summary['offline']['by_method'] as $method => $agg) {
            $rows[] = ['POS '.strtoupper((string) $method), (string) $agg['count'].' trx', number_format($agg['total'], 2, ',', ''), '', ''];
        }
        $rows[] = ['TOTAL PENERIMAAN', (string) ($summary['online']['count'] + $summary['offline']['count']).' trx', number_format($summary['penerimaan'], 2, ',', ''), '', ''];
        $rows[] = [];
        $rows[] = ['PENGELUARAN PER KATEGORI', 'JUMLAH', 'NOMINAL', '', ''];
        foreach ($summary['expenses']['by_category'] as $category => $agg) {
            $rows[] = [Expense::CATEGORIES[$category] ?? $category, (string) $agg['count'].' entri', number_format($agg['total'], 2, ',', ''), '', ''];
        }
        $rows[] = ['TOTAL PENGELUARAN', (string) $summary['expenses']['count'].' entri', number_format($summary['expenses']['total'], 2, ',', ''), '', ''];
        $rows[] = [];
        $rows[] = ['NETO (PENERIMAAN − PENGELUARAN)', '', number_format($summary['neto'], 2, ',', ''), '', ''];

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
            'Content-Disposition' => "attachment; filename=\"keuangan-{$month}.csv\"",
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon}
     */
    private function resolveMonth(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ], [
            'month.date_format' => 'Format bulan harus YYYY-MM (contoh: 2026-12).',
        ]);

        $month = $validated['month'] ?? now('Asia/Jakarta')->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth();

        return [$month, $start, $start->copy()->endOfMonth()];
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'category' => ['required', 'in:'.implode(',', array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'category.in' => 'Kategori pengeluaran tidak valid.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
        ]);
    }
}
