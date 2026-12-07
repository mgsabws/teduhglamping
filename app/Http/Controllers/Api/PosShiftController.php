<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosShift;
use App\Models\PosTransaction;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     */
    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $existing = PosShift::query()
            ->where('user_id', $request->user()->id)
            ->active()
            ->exists();

        if ($existing) {
            return response()->json([
                'message' => 'Shift masih berjalan. Tutup shift lama dulu sebelum membuka yang baru.',
            ], 422);
        }

        $shift = PosShift::create([
            'user_id' => $request->user()->id,
            'opening_cash' => $validated['opening_cash'],
            'opened_at' => now(),
        ]);

        AuditLogger::log(
            'pos.shift.opened',
            'Shift kasir dibuka: '.$shift->user->name.' (modal awal Rp '.number_format((float) $shift->opening_cash, 0, ',', '.').')',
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
     */
    public function close(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'closing_cash_actual' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = PosShift::query()
            ->where('user_id', $request->user()->id)
            ->active()
            ->latest('opened_at')
            ->first();

        if ($shift === null) {
            return response()->json([
                'message' => 'Tidak ada shift aktif yang perlu ditutup.',
            ], 422);
        }

        $cashSales = (float) PosTransaction::query()
            ->where('user_id', $shift->user_id)
            ->where('payment_method', 'cash')
            ->where('created_at', '>=', $shift->opened_at)
            ->sum('total_amount');

        $expected = (float) $shift->opening_cash + $cashSales;
        $actual = (float) $validated['closing_cash_actual'];
        $variance = $actual - $expected;

        $shift->update([
            'closing_cash_actual' => $actual,
            'expected_cash' => $expected,
            'cash_sales' => $cashSales,
            'variance' => $variance,
            'notes' => $validated['notes'] ?? null,
            'closed_at' => now(),
        ]);

        AuditLogger::log(
            'pos.shift.closed',
            'Shift kasir ditutup: '.$shift->user->name.' (selisih Rp '.number_format($variance, 0, ',', '.').')',
            $shift,
            [
                'shift_id' => $shift->id,
                'opening_cash' => (float) $shift->opening_cash,
                'cash_sales' => $cashSales,
                'expected_cash' => $expected,
                'closing_cash_actual' => $actual,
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
        $cashSales = $shift->closed_at !== null
            ? ($shift->cash_sales !== null ? (float) $shift->cash_sales : null)
            : (float) PosTransaction::query()
                ->where('user_id', $shift->user_id)
                ->where('payment_method', 'cash')
                ->where('created_at', '>=', $shift->opened_at)
                ->sum('total_amount');

        $expected = $shift->closed_at !== null
            ? (float) $shift->expected_cash
            : (float) $shift->opening_cash + (float) $cashSales;

        return [
            'id' => $shift->id,
            'opened_at' => $shift->opened_at?->toIso8601String(),
            'closed_at' => $shift->closed_at?->toIso8601String(),
            'opening_cash' => (float) $shift->opening_cash,
            'cash_sales' => $cashSales,
            'expected_cash' => $expected,
            'closing_cash_actual' => $shift->closing_cash_actual !== null ? (float) $shift->closing_cash_actual : null,
            'variance' => $shift->variance !== null ? (float) $shift->variance : null,
            'notes' => $shift->notes,
        ];
    }
}
