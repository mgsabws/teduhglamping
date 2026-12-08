<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesExpenseReceipts;
use App\Models\Expense;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengeluaran versi KASIR (makanan & minuman) — belanja bahan/operasional
 * dicatat langsung oleh kasir yang belanja (user_id = kasir pembuat),
 * lengkap dengan foto nota. Admin TIDAK perlu turun tangan: halaman
 * Keuangan admin memantau & mengoreksi bila perlu; masing-masing kasir
 * hanya melihat belanjaannya sendiri di halaman ini (laporan terpisah).
 */
class KasirExpenseController extends Controller
{
    use ManagesExpenseReceipts;

    public function index(Request $request): View
    {
        [$month, $start, $end] = $this->resolveMonth($request);

        $userId = $request->user()?->id;

        // Hanya pengeluaran milik kasir yang sedang login (laporan per kasir).
        $mine = Expense::query()
            ->with('images')
            ->where('user_id', $userId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $byCategory = [];
        $total = 0.0;
        foreach ($mine as $expense) {
            $byCategory[$expense->category] = ($byCategory[$expense->category] ?? 0) + (float) $expense->amount;
            $total += (float) $expense->amount;
        }

        return view('kasir.expenses.index', [
            'month' => $month,
            'expenses' => $mine,
            'byCategory' => $byCategory,
            'total' => $total,
            'categories' => Expense::CATEGORIES,
            'previousMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $start->copy()->addMonth()->format('Y-m'),
            'today' => now('Asia/Jakarta')->toDateString(),
            'foodMode' => $request->user()?->role === User::ROLE_KASIR_MAKANAN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateExpenseInput($request);

        $expense = Expense::create([
            'date' => $validated['date'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'note' => $validated['note'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        $receipt = $this->storeReceipt($expense, $request->file('receipt'));

        AuditLogger::log(
            'expense.created',
            'Pengeluaran dicatat kasir: '.Expense::CATEGORIES[$validated['category']].' Rp '.number_format((float) $validated['amount'], 0, ',', '').($receipt ? ' (+foto nota)' : ''),
            $expense,
            [
                'expense_id' => $expense->id,
                'date' => $validated['date'],
                'category' => $validated['category'],
                'amount' => (float) $validated['amount'],
                'note' => $validated['note'] ?? null,
                'receipt_image_id' => $receipt?->id,
                'recorded_by_role' => $request->user()?->role,
            ],
            $request,
            $receipt !== null ? ['file_name' => basename($receipt->path), 'file_path' => $receipt->path] : null
        );

        return redirect()
            ->route('kasir.pengeluaran.index', ['month' => Carbon::parse($validated['date'], 'Asia/Jakarta')->format('Y-m')])
            ->with('success', 'Pengeluaran tercatat — admin dapat memantaunya di menu Keuangan.');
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
}
