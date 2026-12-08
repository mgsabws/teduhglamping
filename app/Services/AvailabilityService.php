<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class AvailabilityService
{
    public const BLOCKING_STATUSES = ['pending', 'waiting_verification', 'paid', 'confirmed'];

    /** @return Collection<int, Unit> */
    public function availableUnits(Carbon $checkIn, Carbon $checkOut, ?string $type = null): Collection
    {
        $query = Unit::query()->where('stock', '>', 0)->orderBy('name');

        if ($type !== null) {
            $query->where('type', $type);
        }

        $booked = $this->bookedCountPerUnit($checkIn, $checkOut);

        return $query->get()
            ->filter(fn (Unit $unit): bool => $unit->stock - ($booked[$unit->id] ?? 0) > 0)
            ->values();
    }

    /** @return array{0: string, 1: string} */
    /**
     * Hitungan reservasi aktif per unit pada interval [checkIn, checkOut].
     *
     * Memakai kolom turunan ber-index check_in_at/check_out_at (wall-clock
     * Jakarta, disinkronkan model saat save) — range scan ter-index, tanpa
     * STR_TO_DATE per-row seperti versi lama.
     *
     * @return array<int, int>
     */
    public function bookedCountPerUnit(Carbon $checkIn, Carbon $checkOut): array
    {
        $in = $checkIn->format('Y-m-d H:i:s');
        $out = $checkOut->format('Y-m-d H:i:s');
        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        return Reservation::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereNotNull('unit_id')
            ->where('check_out_at', '>', $now)
            ->where('check_in_at', '<', $out)
            ->where('check_out_at', '>', $in)
            ->selectRaw('unit_id, COUNT(*) as aggregate')
            ->groupBy('unit_id')
            ->pluck('aggregate', 'unit_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    public function remainingCapacity(int $unitId, Carbon $checkIn, Carbon $checkOut): int
    {
        $unit = Unit::query()->find($unitId);
        if ($unit === null) {
            return 0;
        }

        $in = $checkIn->format('Y-m-d H:i:s');
        $out = $checkOut->format('Y-m-d H:i:s');
        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $overlapping = Reservation::query()
            ->where('unit_id', $unit->id)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('check_out_at', '>', $now)
            ->where('check_in_at', '<', $out)
            ->where('check_out_at', '>', $in)
            ->count();

        return max(0, (int) $unit->stock - $overlapping);
    }

    /**
     * Sisa slot per tipe unit (glamping/aula) per tanggal dalam satu bulan —
     * untuk kalender ketersediaan publik. Semantik malam: reservasi menempati
     * tanggal D jika check_in <= D < check_out (hari check-out bebas);
     * reservasi same-day (tenda harian/6 jam, check-out <= check-in) menempati
     * tanggal check-in. Status BLOCKING_STATUSES, okupansi per hari dibatasi
     * stok unit masing-masing.
     *
     * @return array{days: array<int, array{date: string, day: int, glamping: int, aula: int}>, totals: array{glamping: int, aula: int}}
     */
    /**
     * Hitungan reservasi aktif per unit per hari dalam satu bulan
     * (unit_id => [hari => jumlah]) — SEMANTIK TUNGGAL dipakai kalender
     * ketersediaan publik (dailyRemainingByType), dasbor (tren okupansi),
     * dan Kalender Okupansi admin (OccupancyController):
     * - Malam: menempati tanggal D jika check_in <= D < check_out
     *   (hari check-out bebas);
     * - Same-day (tenda harian/6 jam: check-out == check-in) atau data
     *   terbalik (check-out < check-in) menempati HARI CHECK-IN — konsisten
     *   dengan bookedCountPerUnit() yang memblokir booking pada interval jam
     *   bertumpang tindih di hari sama.
     *
     * @return array<int, array<int, int>>
     */
    public function monthlyUnitOccupancy(Carbon $monthStart, int $daysInMonth): array
    {
        $monthEnd = $monthStart->copy()->day($daysInMonth);

        $reservations = Reservation::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereNotNull('unit_id')
            // <= : check-in di tanggal terakhir bulan tetap menempati malam
            // terakhir (mis. malam 31 Des harus terhitung terisi). whereDate()
            // dipertahankan alih-alih where() polos: sqlite menyimpan tanggal
            // sebagai string 'Y-m-d H:i:s' sehingga perbandingan terhadap
            // 'Y-m-d' gagal; volume tabel kecil, benefit indeks tidak
            // signifikan dibanding kompatibilitas lintas engine (test).
            ->whereDate('check_in_date', '<=', $monthEnd->toDateString())
            // >= : reservasi same-day pada tanggal 1 bulan ikut terfilter.
            ->whereDate('check_out_date', '>=', $monthStart->toDateString())
            ->get(['unit_id', 'check_in_date', 'check_out_date']);

        // unit_id => [hari => jumlah reservasi aktif malam itu]
        $counts = [];
        foreach ($reservations as $reservation) {
            // Perbandingan tanggal (string Y-m-d) — kebal beda timezone
            // Carbon::parse (UTC app) vs $monthStart (Asia/Jakarta).
            $checkInDate = Carbon::parse($reservation->check_in_date)->toDateString();
            $checkOutDate = Carbon::parse($reservation->check_out_date)->toDateString();

            if ($checkOutDate <= $checkInDate) {
                $checkOutDate = Carbon::parse($checkInDate)->addDay()->toDateString();
            }

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dateString = $monthStart->copy()->day($day)->toDateString();

                if ($dateString >= $checkInDate && $dateString < $checkOutDate) {
                    $counts[$reservation->unit_id][$day] = ($counts[$reservation->unit_id][$day] ?? 0) + 1;
                }
            }
        }

        return $counts;
    }

    public function dailyRemainingByType(Carbon $monthStart, int $daysInMonth): array
    {
        $units = Unit::query()->whereIn('type', ['glamping', 'aula'])->get(['id', 'type', 'stock']);

        $stockByType = ['glamping' => 0, 'aula' => 0];
        $unitMeta = [];
        foreach ($units as $unit) {
            $stockByType[$unit->type] += (int) $unit->stock;
            $unitMeta[$unit->id] = ['type' => $unit->type, 'stock' => (int) $unit->stock];
        }

        $counts = $this->monthlyUnitOccupancy($monthStart, $daysInMonth);

        $days = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $bookedByType = ['glamping' => 0, 'aula' => 0];

            foreach ($counts as $unitId => $perDay) {
                $meta = $unitMeta[$unitId] ?? null;
                if ($meta === null || ! isset($perDay[$day])) {
                    continue;
                }

                // Okupansi satu malam tidak melebihi kapasitas fisik unit.
                $bookedByType[$meta['type']] += min($perDay[$day], $meta['stock']);
            }

            $days[] = [
                'date' => $monthStart->copy()->day($day)->toDateString(),
                'day' => $day,
                'glamping' => max(0, $stockByType['glamping'] - $bookedByType['glamping']),
                'aula' => max(0, $stockByType['aula'] - $bookedByType['aula']),
            ];
        }

        return ['days' => $days, 'totals' => $stockByType];
    }

    public function lockUnitForStay(int $unitId, Carbon $checkIn, Carbon $checkOut, ?int $excludeReservationId = null): Unit
    {
        $unit = Unit::query()->whereKey($unitId)->lockForUpdate()->firstOrFail();

        $in = $checkIn->format('Y-m-d H:i:s');
        $out = $checkOut->format('Y-m-d H:i:s');
        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $overlapping = Reservation::query()
            ->where('unit_id', $unit->id)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->when($excludeReservationId !== null, fn ($q) => $q->whereKeyNot($excludeReservationId))
            ->where('check_out_at', '>', $now)
            ->where('check_in_at', '<', $out)
            ->where('check_out_at', '>', $in)
            ->lockForUpdate()
            ->count();

        if ($unit->stock - $overlapping <= 0) {
            throw new \RuntimeException('Unit/glamping sedang digunakan atau penuh pada jam tersebut.');
        }

        return $unit;
    }
}
