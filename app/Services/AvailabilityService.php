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
    protected function overlapExpressions(): array
    {
        $driver = Reservation::query()->getModel()->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            // check_in_date bisa tersimpan sebagai 'YYYY-MM-DD' atau 'YYYY-MM-DD 00:00:00' (cast date),
            // jadi normalisasi ke tanggal saja agar datetime() valid untuk deteksi overlap.
            $startExpr = "datetime(date(check_in_date) || ' ' || COALESCE(time(check_in_time),'00:00:00'))";
            $endExpr = "datetime(date(check_out_date) || ' ' || COALESCE(time(check_out_time),'23:59:59'))";
        } else {
            $startExpr = "STR_TO_DATE(CONCAT(DATE(check_in_date),' ',COALESCE(check_in_time,'00:00:00')), '%Y-%m-%d %H:%i:%s')";
            $endExpr = "STR_TO_DATE(CONCAT(DATE(check_out_date),' ',COALESCE(check_out_time,'23:59:59')), '%Y-%m-%d %H:%i:%s')";
        }

        return [$startExpr, $endExpr];
    }

    /** @return array<int, int> */
    public function bookedCountPerUnit(Carbon $checkIn, Carbon $checkOut): array
    {
        [$startExpr, $endExpr] = $this->overlapExpressions();
        $in = $checkIn->format('Y-m-d H:i:s');
        $out = $checkOut->format('Y-m-d H:i:s');
        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        return Reservation::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereNotNull('unit_id')
            ->whereRaw("$endExpr > ?", [$now])
            ->whereRaw("$startExpr < ?", [$out])
            ->whereRaw("$endExpr > ?", [$in])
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

        [$startExpr, $endExpr] = $this->overlapExpressions();
        $in = $checkIn->format('Y-m-d H:i:s');
        $out = $checkOut->format('Y-m-d H:i:s');
        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $overlapping = Reservation::query()
            ->where('unit_id', $unit->id)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereRaw("$endExpr > ?", [$now])
            ->whereRaw("$startExpr < ?", [$out])
            ->whereRaw("$endExpr > ?", [$in])
            ->count();

        return max(0, (int) $unit->stock - $overlapping);
    }

    /**
     * Sisa slot per tipe unit (glamping/aula) per tanggal dalam satu bulan —
     * untuk kalender ketersediaan publik. Semantik malam: reservasi menempati
     * tanggal D jika check_in <= D < check_out (hari check-out bebas), status
     * BLOCKING_STATUSES, okupansi per hari dibatasi stok unit masing-masing.
     *
     * @return array{days: array<int, array{date: string, day: int, glamping: int, aula: int}>, totals: array{glamping: int, aula: int}}
     */
    public function dailyRemainingByType(Carbon $monthStart, int $daysInMonth): array
    {
        $units = Unit::query()->whereIn('type', ['glamping', 'aula'])->get(['id', 'type', 'stock']);

        $stockByType = ['glamping' => 0, 'aula' => 0];
        $unitMeta = [];
        foreach ($units as $unit) {
            $stockByType[$unit->type] += (int) $unit->stock;
            $unitMeta[$unit->id] = ['type' => $unit->type, 'stock' => (int) $unit->stock];
        }

        $monthEnd = $monthStart->copy()->day($daysInMonth);

        $reservations = Reservation::query()
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->whereNotNull('unit_id')
            ->whereDate('check_in_date', '<', $monthEnd->toDateString())
            ->whereDate('check_out_date', '>', $monthStart->toDateString())
            ->get(['unit_id', 'check_in_date', 'check_out_date']);

        // unit_id => [hari => jumlah reservasi aktif malam itu]
        $counts = [];
        foreach ($reservations as $reservation) {
            // Perbandingan tanggal (string Y-m-d) — kebal beda timezone
            // Carbon::parse (UTC app) vs $monthStart (Asia/Jakarta).
            $checkInDate = Carbon::parse($reservation->check_in_date)->toDateString();
            $checkOutDate = Carbon::parse($reservation->check_out_date)->toDateString();

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dateString = $monthStart->copy()->day($day)->toDateString();

                if ($dateString >= $checkInDate && $dateString < $checkOutDate) {
                    $counts[$reservation->unit_id][$day] = ($counts[$reservation->unit_id][$day] ?? 0) + 1;
                }
            }
        }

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

        [$startExpr, $endExpr] = $this->overlapExpressions();
        $in = $checkIn->format('Y-m-d H:i:s');
        $out = $checkOut->format('Y-m-d H:i:s');
        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $overlapping = Reservation::query()
            ->where('unit_id', $unit->id)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->when($excludeReservationId !== null, fn ($q) => $q->whereKeyNot($excludeReservationId))
            ->whereRaw("$endExpr > ?", [$now])
            ->whereRaw("$startExpr < ?", [$out])
            ->whereRaw("$endExpr > ?", [$in])
            ->lockForUpdate()
            ->count();

        if ($unit->stock - $overlapping <= 0) {
            throw new \RuntimeException('Unit/glamping sedang digunakan atau penuh pada jam tersebut.');
        }

        return $unit;
    }
}
