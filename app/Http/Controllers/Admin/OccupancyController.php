<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
     * tiap unit per tanggal. Semantik okupansi diambil dari
     * AvailabilityService::monthlyUnitOccupancy() — sumber yang sama dengan
     * kalender ketersediaan publik & tren dasbor (malam: check-in ≤ D <
     * check-out; tenda same-day/6 jam menempati hari check-in).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['sometimes', 'date_format:Y-m'],
        ]);

        $month = isset($validated['month'])
            ? Carbon::createFromFormat('Y-m', $validated['month'], 'Asia/Jakarta')->startOfMonth()
            : Carbon::now('Asia/Jakarta')->startOfMonth();

        $daysInMonth = $month->daysInMonth;

        $units = Unit::query()
            ->whereIn('type', self::TRACKED_TYPES)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        // Logika hitungan(okupansi per unit per hari) DIAMBIL DARI SERVICE
        // YANG SAMA dengan kalender ketersediaan publik & tren dasbor —
        // dulu controller punya salinan logika malam yang lupa menyertakan
        // reservasi same-day (tenda 6 jam) → okupansi 0% padahal terisi.
        /** @var array<int, array<int, int>> $occupancy unit_id => day => count */
        $occupancy = app(AvailabilityService::class)->monthlyUnitOccupancy($month, $daysInMonth);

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
        // Satu desimal — pembulatan ke integer membuat okupansi rendah
        // terlihat "0%" seolah data tidak terbaca (mis. 1 slot-day = 0,46%).
        $averageOccupancy = $capacityDaySlots > 0
            ? (float) round($occupiedCapped / $capacityDaySlots * 100, 1)
            : 0.0;

        $previousMonth = $month->copy()->subMonth()->format('Y-m');
        $nextMonth = $month->copy()->addMonth()->format('Y-m');

        return view('admin.occupancy', compact(
            'units', 'occupancy', 'month', 'daysInMonth',
            'averageOccupancy', 'previousMonth', 'nextMonth',
        ));
    }
}
