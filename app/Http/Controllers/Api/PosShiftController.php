<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosShiftController extends Controller
{
    /**
     * Shift kasir yang masih aktif milik user login (atau null).
     */
    public function current(Request $request): JsonResponse
    {
        $shift = PosShift::query()
            ->where('user_id', $request->user()->id)
            ->active()
            ->latest('opened_at')
            ->first();

        return response()->json([
            'shift' => $shift ? $this->present($shift) : null,
        ]);
    }

    /**
     * Buka shift baru dengan modal awal uang tunai di laci.
     * Satu shift aktif per kasir — buka kedua ditolak.
     *
     * Check-ada + create dibungkus transaksi dengan lock baris user agar
     * dua request paralel (double-click / dua tab) tidak bisa membuat dua
     * shift aktif sekaligus — invariant audit "satu kasir satu shift".
     */
    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $result = DB::transaction(function () use ($request, $validated): array {
            // Lock baris user menserialkan buka-shift per kasir.
            User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            $existing = PosShift::query()
                ->where('user_id', $request->user()->id)
                ->active()
                ->exists();

            if ($existing) {
                return ['opened' => false];
            }

            return [
                'opened' => true,
                'shift' => PosShift::create([
                    'user_id' => $request->user()->id,
                    'opening_cash' => $validated['opening_cash'],
                    'opened_at' => now(),
                ]),
            ];
        });

        if (! $result['opened']) {
            return response()->json([
                'message' => 'Shift masih berjalan. Tutup shift lama dulu sebelum membuka yang baru.',
            ], 422);
        }

        /** @var PosShift $shift */
        $shift = $result['shift'];
        $actor = $request->user();

        AuditLogger::log(
            'pos.shift.opened',
            'Shift kasir dibuka: '.$actor->name.' (modal awal Rp '.number_format((float) $shift->opening_cash, 0, ',', '.').')',
            $shift,
            ['shift_id' => $shift->id, 'opening_cash' => (float) $shift->opening_cash],
            $request,
        );

        return response()->json([
            'message' => 'Shift dibuka. Selamat bekerja!',
            'shift' => $this->present($shift),
        ], 201);
    }

    /**
     * Tutup shift: kasir memasukkan hitungan fisik uang di laci.
     * expected = modal awal + penjualan tunai sistem sejak shift dibuka;
     * variance = fisik − expected (negatif = kurang, positif = lebih).
     *
     * Hitung + update atomik dalam transaksi dengan lock baris shift —
     * double-click tutup tidak menduplikasi penutupan dan penjualan yang
     * dihitung tidak bisa menyelip di tengah kalkulasi.
     */
    public function close(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'closing_cash_actual' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $validated): array {
            $shift = PosShift::query()
                ->where('user_id', $request->user()->id)
                ->active()
                ->latest('opened_at')
                ->lockForUpdate()
                ->first();

            if ($shift === null) {
                return ['closed' => false];
            }

            $salesByMethod = PosTransaction::query()
                ->where('user_id', $shift->user_id)
                ->where('created_at', '>=', $shift->opened_at)
                ->selectRaw('payment_method, SUM(total_amount) as amount')
                ->groupBy('payment_method')
                ->pluck('amount', 'payment_method');

            $cashSales = (float) ($salesByMethod['cash'] ?? 0);
            $qrisSales = (float) ($salesByMethod['qris'] ?? 0);
            $transferSales = (float) ($salesByMethod['transfer'] ?? 0);

            $expected = (float) $shift->opening_cash + $cashSales;
            $actual = (float) $validated['closing_cash_actual'];
            $variance = $actual - $expected;

            $shift->update([
                'closing_cash_actual' => $actual,
                'expected_cash' => $expected,
                'cash_sales' => $cashSales,
                'qris_sales' => $qrisSales,
                'transfer_sales' => $transferSales,
                'variance' => $variance,
                'notes' => $validated['notes'] ?? null,
                'closed_at' => now(),
            ]);

            return ['closed' => true, 'shift' => $shift, 'variance' => $variance];
        });

        if (! $result['closed']) {
            return response()->json([
                'message' => 'Tidak ada shift aktif yang perlu ditutup.',
            ], 422);
        }

        /** @var PosShift $shift */
        $shift = $result['shift'];
        $variance = $result['variance'];
        $actor = $request->user();

        AuditLogger::log(
            'pos.shift.closed',
            'Shift kasir ditutup: '.$actor->name.' (selisih Rp '.number_format($variance, 0, ',', '.').')',
            $shift,
            [
                'shift_id' => $shift->id,
                'opening_cash' => (float) $shift->opening_cash,
                'cash_sales' => (float) $shift->cash_sales,
                'expected_cash' => (float) $shift->expected_cash,
                'closing_cash_actual' => (float) $shift->closing_cash_actual,
                'variance' => $variance,
            ],
            $request,
        );

        return response()->json([
            'message' => $variance == 0
                ? 'Shift ditutup — uang cocok dengan sistem. ✓'
                : ($variance < 0
                    ? 'Shift ditutup — uang KURANG Rp '.number_format(abs($variance), 0, ',', '.').' dari catatan sistem.'
                    : 'Shift ditutup — uang LEBIH Rp '.number_format($variance, 0, ',', '.').' dari catatan sistem.'),
            'shift' => $this->present($shift->fresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PosShift $shift): array
    {
        if ($shift->closed_at !== null) {
            return [
                'id' => $shift->id,
                'opened_at' => $shift->opened_at?->toIso8601String(),
                'closed_at' => $shift->closed_at?->toIso8601String(),
                'opening_cash' => (float) $shift->opening_cash,
                'cash_sales' => $shift->cash_sales !== null ? (float) $shift->cash_sales : null,
                'qris_sales' => $shift->qris_sales !== null ? (float) $shift->qris_sales : null,
                'transfer_sales' => $shift->transfer_sales !== null ? (float) $shift->transfer_sales : null,
                'expected_cash' => (float) $shift->expected_cash,
                'closing_cash_actual' => $shift->closing_cash_actual !== null ? (float) $shift->closing_cash_actual : null,
                'variance' => $shift->variance !== null ? (float) $shift->variance : null,
                'notes' => $shift->notes,
            ];
        }

        $salesByMethod = PosTransaction::query()
            ->where('user_id', $shift->user_id)
            ->where('created_at', '>=', $shift->opened_at)
            ->selectRaw('payment_method, SUM(total_amount) as amount')
            ->groupBy('payment_method')
            ->pluck('amount', 'payment_method');

        $cashSales = (float) ($salesByMethod['cash'] ?? 0);

        return [
            'id' => $shift->id,
            'opened_at' => $shift->opened_at?->toIso8601String(),
            'closed_at' => null,
            'opening_cash' => (float) $shift->opening_cash,
            'cash_sales' => $cashSales,
            'qris_sales' => (float) ($salesByMethod['qris'] ?? 0),
            'transfer_sales' => (float) ($salesByMethod['transfer'] ?? 0),
            'expected_cash' => (float) $shift->opening_cash + $cashSales,
            'closing_cash_actual' => null,
            'variance' => null,
            'notes' => null,
        ];
    }
}
