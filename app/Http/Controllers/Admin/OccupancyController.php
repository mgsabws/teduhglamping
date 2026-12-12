<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\UnitBlock;
use App\Services\AuditLogger;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OccupancyController extends Controller
{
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

        // Semua produk sewa (glamping, aula, alat_wisata, dll.) wajib tampil —
        // okupansi bukan hanya tenda/aula. Reservasi per unit sudah dihitung
        // AvailabilityService::monthlyUnitOccupancy() tanpa filter tipe.
        $units = Unit::query()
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

        // Blokir tanggal aktif (hari ini ke depan) — acara desa/maintenance/
        // libur; unit terblokir tidak bisa dipesan baru pada malam-malamnya.
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $blocks = UnitBlock::query()
            ->with('unit:id,name,type')
            ->where(function ($query) use ($today): void {
                $query
                    ->whereDate('date', '>=', $today)
                    ->orWhere(function ($ongoing) use ($today): void {
                        $ongoing
                            ->whereDate('date', '<', $today)
                            ->whereNotNull('date_to')
                            ->whereDate('date_to', '>=', $today);
                    });
            })
            ->orderBy('date')
            ->get();

        // Semua unit bisa diblokir (glamping/aula/alat wisata) — pilihan form.
        $blockableUnits = Unit::query()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type', 'stock']);

        // Penanda 🚫 pada kalender: hari terblokir per unit dalam bulan tampil.
        $blockedDays = [];
        $monthEnd = $month->copy()->endOfMonth();
        foreach ($blocks as $block) {
            $from = $block->date->max($month);
            $to = $block->lastNight()->min($monthEnd);
            for ($cursor = $from->copy(); $cursor <= $to; $cursor->addDay()) {
                $blockedDays[$block->unit_id][$cursor->day] = $block->reason;
            }
        }

        // Tracker kamar glamping real-time (merah/kuning/hijau per slot).
        $tracker = app(AvailabilityService::class)->glampingSlotTracker();

        return view('admin.occupancy', compact(
            'units', 'occupancy', 'month', 'daysInMonth',
            'averageOccupancy', 'previousMonth', 'nextMonth',
            'blocks', 'blockableUnits', 'tracker', 'blockedDays',
        ));
    }

    /**
     * JSON tracker kamar glamping — polling ringan dari halaman okupansi
     * (auto-refresh 60 dtk) tanpa reload halaman.
     */
    public function tracker(): JsonResponse
    {
        return response()->json(app(AvailabilityService::class)->glampingSlotTracker());
    }

    /**
     * Blokir tanggal per unit (acara desa/maintenance/liburan) — booking
     * baru pada malam-malam blokir ditolak; reservasi yang sudah ada tetap
     * sah (check-in tidak terpengaruh).
     */
    public function storeBlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'exists:units,id'],
            'date' => ['required', 'date', 'after_or_equal:'.Carbon::now('Asia/Jakarta')->toDateString()],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'date.after_or_equal' => 'Tanggal blokir tidak boleh di masa lampau.',
        ]);

        // date_to dibandingkan dengan date yang sudah lolos validasi di atas
        // (dua tahap — $validated belum ada di dalam validate() yang sama).
        $request->validate([
            'date_to' => ['nullable', 'date', 'after_or_equal:'.$validated['date']],
        ], [
            'date_to.after_or_equal' => 'Tanggal akhir harus sama/sesudah tanggal mulai.',
        ]);

        $block = UnitBlock::create([
            'unit_id' => $validated['unit_id'],
            'date' => $validated['date'],
            'date_to' => $validated['date_to'] ?? null,
            'reason' => $validated['reason'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        AuditLogger::log(
            'unit.blocked',
            'Unit diblokir: '.($block->unit?->name ?? '#'.$block->unit_id).' '.$block->date->format('d/m/Y')
                .($block->date_to ? '–'.$block->date_to->format('d/m/Y') : '')
                .($validated['reason'] ? ' ('.$validated['reason'].')' : ''),
            $block,
            [
                'unit_id' => $validated['unit_id'],
                'date' => $validated['date'],
                'date_to' => $validated['date_to'] ?? null,
                'reason' => $validated['reason'] ?? null,
            ],
            $request
        );

        return redirect()->route('admin.occupancy')->with('success', 'Tanggal berhasil diblokir.');
    }

    public function destroyBlock(Request $request, UnitBlock $unitBlock): RedirectResponse
    {
        $snapshot = [
            'unit_id' => $unitBlock->unit_id,
            'unit_name' => $unitBlock->unit?->name,
            'date' => $unitBlock->date?->toDateString(),
            'date_to' => $unitBlock->date_to?->toDateString(),
            'reason' => $unitBlock->reason,
        ];

        $unitBlock->delete();

        AuditLogger::log(
            'unit.unblocked',
            'Blokir dibatalkan: '.($snapshot['unit_name'] ?? '#'.$snapshot['unit_id']).' '.$snapshot['date'],
            $unitBlock,
            $snapshot,
            $request
        );

        return redirect()->route('admin.occupancy')->with('success', 'Blokir dibatalkan — unit kembali bisa dipesan.');
    }
}
