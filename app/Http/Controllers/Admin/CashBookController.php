<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SanitizesCsv;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PosShift;
use App\Models\PosTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buku Kas Harian — laporan keuangan BUMDes per hari: penerimaan POS per
 * metode, pembayaran online terverifikasi, dan selisih shift yang ditutup
 * pada hari itu. Ready print & export CSV untuk arsip keuangan.
 */
class CashBookController extends Controller
{
    use SanitizesCsv;

    public function index(Request $request): View
    {
        [$date, $startAt, $endAt] = $this->resolveDate($request);

        return view('admin.cashbook.index', $this->buildReport($date, $startAt, $endAt));
    }

    public function export(Request $request): StreamedResponse
    {
        [$date, $startAt, $endAt] = $this->resolveDate($request);
        $report = $this->buildReport($date, $startAt, $endAt);

        $rows = [];
        foreach ($report['posByMethod'] as $label => $amount) {
            $rows[] = [$label, $amount];
        }
        foreach ($report['onlineRows'] as $row) {
            $rows[] = ['Online · '.$row['order_code'].' ('.$row['channel'].')', $row['amount']];
        }
        foreach ($report['shiftRows'] as $row) {
            $rows[] = ['Selisih shift '.$row['cashier'].' ('.$row['reference'].')', $row['variance']];
        }
        $rows[] = ['TOTAL HARI INI', $report['grandTotal']];

        $callback = function () use ($rows, $date): void {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Buku Kas Harian — '.$date]);
            fputcsv($file, []);
            fputcsv($file, ['Kanal / Referensi', 'Nominal (Rp)']);

            foreach ($rows as [$label, $amount]) {
                fputcsv($file, [
                    $this->sanitizeCsvCell((string) $label),
                    number_format((float) $amount, 2, ',', ''),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"buku-kas-{$date}.csv\"",
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon}
     */
    private function resolveDate(Request $request): array
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? Carbon::now('Asia/Jakarta')->toDateString();

        return [
            $date,
            Carbon::parse($date.' 00:00:00', 'Asia/Jakarta')->utc(),
            Carbon::parse($date.' 23:59:59', 'Asia/Jakarta')->utc(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(string $date, Carbon $startAt, Carbon $endAt): array
    {
        // POS per metode (transaksi void/soft-delete otomatis exclude).
        $posByMethodRaw = PosTransaction::query()
            ->whereBetween('created_at', [$startAt, $endAt])
            ->selectRaw('payment_method, COUNT(*) as total, SUM(total_amount) as amount')
            ->groupBy('payment_method')
            ->get();

        $labels = ['cash' => 'POS Tunai', 'qris' => 'POS QRIS', 'transfer' => 'POS Transfer'];
        $posByMethod = [];
        $posCount = 0;
        $posTotal = 0.0;
        foreach ($posByMethodRaw as $row) {
            $label = $labels[$row->payment_method] ?? ('POS '.strtoupper((string) $row->payment_method));
            $posByMethod[$label] = (float) $row->amount;
            $posCount += (int) $row->total;
            $posTotal += (float) $row->amount;
        }

        // Pembayaran online terverifikasi pada hari ini.
        $onlineRows = Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->where('payments.status', 'verified')
            ->whereBetween('payments.verified_at', [$startAt, $endAt])
            ->orderByDesc('payments.verified_at')
            ->get([
                'payments.provider', 'payments.verified_at',
                'reservations.order_code', 'reservations.total_price',
            ])
            ->map(fn (Payment $p): array => [
                'order_code' => (string) $p->order_code,
                'amount' => (float) $p->total_price,
                'channel' => $p->provider === 'midtrans' ? 'Midtrans' : 'Transfer manual',
                'time' => $p->verified_at?->timezone('Asia/Jakarta')->format('H:i'),
            ])
            ->all();

        $onlineTotal = array_sum(array_column($onlineRows, 'amount'));

        // Shift yang DITUTUP pada hari ini (selisih masuk buku kas hari itu).
        $shiftRows = PosShift::query()
            ->with('user:id,name')
            ->whereBetween('closed_at', [$startAt, $endAt])
            ->orderBy('closed_at')
            ->get()
            ->map(fn (PosShift $s): array => [
                'cashier' => (string) ($s->user?->name ?? '-'),
                'reference' => 'POS-'.str_pad((string) $s->id, 4, '0', STR_PAD_LEFT),
                'opened' => $s->opened_at?->timezone('Asia/Jakarta')->format('H:i'),
                'closed' => $s->closed_at?->timezone('Asia/Jakarta')->format('H:i'),
                'variance' => $s->variance !== null ? (float) $s->variance : 0.0,
            ])
            ->all();

        $shiftVarianceTotal = array_sum(array_column($shiftRows, 'variance'));
        $shiftMismatched = count(array_filter($shiftRows, fn (array $r): bool => $r['variance'] != 0.0));

        $activeShifts = PosShift::query()->active()->count();

        return [
            'date' => $date,
            'posByMethod' => $posByMethod,
            'posCount' => $posCount,
            'posTotal' => $posTotal,
            'onlineRows' => $onlineRows,
            'onlineTotal' => $onlineTotal,
            'shiftRows' => $shiftRows,
            'shiftVarianceTotal' => $shiftVarianceTotal,
            'shiftMismatched' => $shiftMismatched,
            'activeShifts' => $activeShifts,
            'grandTotal' => $posTotal + $onlineTotal,
        ];
    }
}