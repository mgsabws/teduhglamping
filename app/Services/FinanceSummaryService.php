<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\PosTransaction;
use Carbon\Carbon;

/**
 * Ringkasan keuangan per bulan (WIB) — SUMBER TUNGGAL untuk halaman
 * Pengeluaran (saldo neto) dan Rekap Keuangan Bulanan (LPJ/export).
 *
 * Pola penerimaan mengikuti CashBookController (konsistensi):
 * - POS per metode pembayaran, transaksi void (soft-delete) otomatis exclude;
 * - online = pembayaran verified dalam bulan (nominal total_price reservasi);
 * - pengeluaran = tabel expenses (kolom date tanggal WIB, tanpa konversi UTC).
 */
class FinanceSummaryService
{
    /**
     * @return array{
     *     month: string,
     *     online: array{count: int, total: float},
     *     offline: array{count: int, total: float, by_method: array<string, array{count: int, total: float}>},
     *     penerimaan: float,
     *     expenses: array{count: int, total: float, by_category: array<string, array{count: int, total: float}>},
     *     neto: float
     * }
     */
    public function forMonth(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $startUtc = $start->copy()->utc();
        $endUtc = $end->copy()->utc();

        // POS (offline) per metode — void/soft-delete otomatis exclude.
        $posRows = PosTransaction::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->selectRaw('payment_method, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('payment_method')
            ->get();

        $byMethod = [];
        $offlineCount = 0;
        $offlineTotal = 0.0;
        foreach ($posRows as $row) {
            $byMethod[(string) $row->payment_method] = ['count' => (int) $row->total, 'total' => (float) $row->amount];
            $offlineCount += (int) $row->total;
            $offlineTotal += (float) $row->amount;
        }

        // Online — pembayaran terverifikasi dalam bulan ini.
        $onlineRow = Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->where('payments.status', 'verified')
            ->whereBetween('payments.verified_at', [$startUtc, $endUtc])
            ->selectRaw('COUNT(*) as total, SUM(reservations.total_price) as amount')
            ->first();

        $onlineCount = (int) ($onlineRow->total ?? 0);
        $onlineTotal = (float) ($onlineRow->amount ?? 0);

        // Pengeluaran per kategori (tanggal WIB langsung).
        $expenseRows = Expense::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('category, COUNT(*) as total, SUM(amount) as amount')
            ->groupBy('category')
            ->get();

        $byCategory = [];
        $expenseCount = 0;
        $expenseTotal = 0.0;
        foreach ($expenseRows as $row) {
            $byCategory[(string) $row->category] = ['count' => (int) $row->total, 'total' => (float) $row->amount];
            $expenseCount += (int) $row->total;
            $expenseTotal += (float) $row->amount;
        }

        $penerimaan = $onlineTotal + $offlineTotal;

        return [
            'month' => $start->format('Y-m'),
            'online' => ['count' => $onlineCount, 'total' => $onlineTotal],
            'offline' => ['count' => $offlineCount, 'total' => $offlineTotal, 'by_method' => $byMethod],
            'penerimaan' => $penerimaan,
            'expenses' => ['count' => $expenseCount, 'total' => $expenseTotal, 'by_category' => $byCategory],
            'neto' => $penerimaan - $expenseTotal,
        ];
    }
}
