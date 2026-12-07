<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Unit;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OccupancyController extends Controller
{
    /**
     * Tipe unit yang dikelola per malam (tenda/glamping & aula).
     *
     * @var list<string>
     */
    private const TRACKED_TYPES = ['glamping', 'aula'];

    /**
     * Kalender okupansi bulanan: berapa reservasi aktif yang menempati
     * tiap unit per tanggal (semantik malam: check_in <= D < check_out,
     * hari check-out tidak terhitung).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['sometimes', 'date_format:Y-m'],
        ]);

        $month = isset($validated['month'])
            ? Carbon::createFromFormat('Y-m', $validated['month'])->startOfMonth()
            : Carbon::now('Asia/Jakarta')->startOfMonth();

        $monthStart = $month->toDateString();
        $daysInMonth = $month->daysInMonth;

        $units = Unit::query()
            ->whereIn('type', self::TRACKED_TYPES)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        // Satu query untuk seluruh bulan; pengelompokan per hari di PHP
        // (dataset kecil: puluhan unit × 31 hari). Check-in tanggal terakhir
        // bulan (31 Des) TETAP menempati malam terakhir → filter <=.
        $reservations = Reservation::query()
            ->whereIn('status', AvailabilityService::BLOCKING_STATUSES)
            ->whereNotNull('unit_id')
            ->whereDate('check_in_date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->whereDate('check_out_date', '>', $monthStart)
            ->get(['unit_id', 'check_in_date', 'check_out_date']);

        /** @var array<int, array<int, int>> $occupancy unit_id => day => count */
        $occupancy = [];

        foreach ($reservations as $reservation) {
            $checkIn = Carbon::parse($reservation->check_in_date);
            $checkOut = Carbon::parse($reservation->check_out_date);

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = $month->copy()->day($day);

                if ($date->gte($checkIn) && $date->lt($checkOut)) {
                    $occupancy[$reservation->unit_id][$day] = ($occupancy[$reservation->unit_id][$day] ?? 0) + 1;
                }
            }
        }

        // Rata-rata okupansi sebulan (terisi / kapasitas-slot-hari), okupansi
        // per hari dibatasi stok unit agar overbooking tidak >100%.
        $capacityDaySlots = $units->sum(fn (Unit $unit): int => $unit->stock * $daysInMonth);
        $occupiedCapped = 0;
        foreach ($occupancy as $unitId => $days) {
            $stock = (int) $units->firstWhere('id', $unitId)?->stock;
            foreach ($days as $count) {
                $occupiedCapped += $stock > 0 ? min($count, $stock) : 0;
            }
        }
        $averageOccupancy = $capacityDaySlots > 0 ? (int) round($occupiedCapped / $capacityDaySlots * 100) : 0;

        $previousMonth = $month->copy()->subMonth()->format('Y-m');
        $nextMonth = $month->copy()->addMonth()->format('Y-m');

        return view('admin.occupancy', compact(
            'units', 'occupancy', 'month', 'daysInMonth',
            'averageOccupancy', 'previousMonth', 'nextMonth',
        ));
    }
}
