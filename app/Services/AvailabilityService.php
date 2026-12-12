<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Unit;
use App\Models\UnitBlock;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class AvailabilityService
{
    public const BLOCKING_STATUSES = ['pending', 'waiting_verification', 'paid', 'confirmed'];

    /**
     * Status yang sudah TERVERIFIKASI (pembelian lunas) untuk tampilan
     * okupansi. Beda dari BLOCKING_STATUSES: order pending/menunggu verifikasi
     * tetap menahan slot kalender, tapi belum boleh dilaporkan sebagai
     * "terisi/dipesan" karena pembayarannya belum diverifikasi.
     *
     * @var list<string>
     */
    public const VERIFIED_STATUSES = ['paid', 'confirmed'];

    /** @return Collection<int, Unit> */
    public function availableUnits(Carbon $checkIn, Carbon $checkOut, ?string $type = null): Collection
    {
        $query = Unit::query()->where('stock', '>', 0)->orderBy('name');

        if ($type !== null) {
            $query->where('type', $type);
        }

        $booked = $this->bookedCountPerUnit($checkIn, $checkOut);
        $blocked = $this->blockedUnitIds($checkIn, $checkOut);

        return $query->get()
            ->filter(fn (Unit $unit): bool => ! in_array($unit->id, $blocked, true) && $unit->stock - ($booked[$unit->id] ?? 0) > 0)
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
            ->whereIn('status', self::VERIFIED_STATUSES)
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
        // Semua produk sewa mengikuti kalender publik — tipe baru yang
        // ditambahkan admin otomatis tampil tanpa mengubah kode di sini.
        $units = Unit::query()->orderBy('type')->orderBy('id')->get(['id', 'type', 'stock']);

        $stockByType = [];
        $unitMeta = [];
        foreach ($units as $unit) {
            $type = (string) $unit->type;
            $stockByType[$type] = ($stockByType[$type] ?? 0) + (int) $unit->stock;
            $unitMeta[$unit->id] = ['type' => $type, 'stock' => (int) $unit->stock];
        }

        // Urutan stabil: glamping, aula, lalu tipe lain sesuai abjad.
        $ordered = [];
        foreach (['glamping', 'aula'] as $priority) {
            if (array_key_exists($priority, $stockByType)) {
                $ordered[$priority] = $stockByType[$priority];
            }
        }
        foreach ($stockByType as $type => $stock) {
            if (! array_key_exists($type, $ordered)) {
                $ordered[$type] = $stock;
            }
        }
        $stockByType = $ordered;

        $counts = $this->monthlyUnitOccupancy($monthStart, $daysInMonth);

        // Unit terblokir pada suatu malam (acara desa/maintenance/liburan) →
        // stoknya tidak tersedia malam itu (booking baru ditolak). Perhitungan
        // per unit: blocked → 0; selain itu stock − min(booked, stock) —
        // ekuivalen dengan rumus agregat lama saat tidak ada blokir.
        $monthEnd = $monthStart->copy()->day($daysInMonth);
        $blocksByDay = [];
        foreach ($this->blocksOverlapping($monthStart->toDateString(), $monthEnd->toDateString()) as $block) {
            $from = $block->date->max($monthStart);
            $to = $block->lastNight()->min($monthEnd);
            $fromStr = $from->toDateString();
            $toStr = $to->toDateString();
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dateString = $monthStart->copy()->day($day)->toDateString();
                if ($dateString >= $fromStr && $dateString <= $toStr) {
                    $blocksByDay[$day][] = $block->unit_id;
                }
            }
        }

        $days = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $remainingByType = array_fill_keys(array_keys($stockByType), 0);

            foreach ($unitMeta as $unitId => $meta) {
                if (in_array($unitId, $blocksByDay[$day] ?? [], true)) {
                    continue;
                }
                $remainingByType[$meta['type']] += $meta['stock'] - min($counts[$unitId][$day] ?? 0, $meta['stock']);
            }

            $dayRow = [
                'date' => $monthStart->copy()->day($day)->toDateString(),
                'day' => $day,
            ];
            foreach ($remainingByType as $type => $remaining) {
                $dayRow[$type] = $remaining;
            }
            $days[] = $dayRow;
        }

        return ['days' => $days, 'totals' => $stockByType];
    }

    /**
     * Blok yang bertumpang tindih rentang tanggal [from, to] inklusif
     * (date_to null = satu tanggal). Dipakai kalender bulanan & penolakan
     * booking baru.
     *
     * @return \Illuminate\Support\Collection<int, UnitBlock>
     */
    public function blocksOverlapping(string $from, string $to)
    {
        return UnitBlock::query()
            ->where(function ($q) use ($from, $to): void {
                $q->where(function ($q2) use ($from, $to): void {
                    $q2->whereNull('date_to')
                        ->whereDate('date', '>=', $from)
                        ->whereDate('date', '<=', $to);
                })->orWhere(function ($q3) use ($from, $to): void {
                    $q3->whereNotNull('date_to')
                        ->whereDate('date', '<=', $to)
                        ->whereDate('date_to', '>=', $from);
                });
            })
            ->get();
    }

    /**
     * ID unit yang terblokir pada minimal satu malam dalam window menginap
     * [checkIn, checkOut) — untuk MENOLAK BOOKING BARU. Check-in reservasi
     * yang sudah ada tidak terpengaruh (lockUnitForStay sengaja tidak ikut
     * memblokir agar guest yang sudah memesan tidak gagal masuk gerbang).
     *
     * @return list<int>
     */
    public function blockedUnitIds(Carbon $checkIn, Carbon $checkOut): array
    {
        // Malam terakhir efektif: checkOut−1 hari, minimal checkIn sendiri
        // (stay same-day/6 jam tetap kena blokir hari itu).
        $lastNight = $checkOut->copy()->subDay()->max($checkIn);

        return $this->blocksOverlapping($checkIn->toDateString(), $lastNight->toDateString())
            ->pluck('unit_id')
            ->unique()
            ->values()
            ->all();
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

    /**
     * Tracker kamar glamping real-time (per slot logical 1..N sesuai stok):
     * - MERAH (occupied): tamu sudah check-in & belum check-out — tampilkan
     *   waktu habis (check-out) + sisa waktu;
     * - KUNING (booked): dipesan untuk malam/hari ini (paid/confirmed, belum
     *   check-in, masa menginap mencakup sekarang) — tampilkan jam check-in;
     * - HIJAU (free): slot bebas malam/hari ini.
     * Slot diisi berturut-turut: yang menginap dulu, lalu yang memesan —
     * penomoran slot adalah urutan logis, bukan identitas tenda fisik
     * (reservasi tidak diikat ke tenda tertentu).
     *
     * @return array{slots: list<array{slot:int, status:string, guest:?string, order_code:?string, expires_at:?string, remaining:?string, checkin_label:?string}>, summary: array{occupied:int, booked:int, free:int, capacity:int}, generated_at: string}
     */
    public function glampingSlotTracker(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        $capacity = (int) Unit::query()->where('type', 'glamping')->sum('stock');

        $glamping = fn (Reservation $reservation): bool => $reservation->unit !== null && $reservation->unit->type === 'glamping';

        // MERAH: SUDAH check-in & belum check-out. Penanda check-in = tiket
        // ter-scan (is_used), BUKAN status 'checked_in' — alur gate mengubah
        // paid → confirmed saat scan, sehingga reservasi yang sudah dipakai
        // tamu sebelumnya tampil "DIPESAN" (salah). Status 'checked_in' tetap
        // diterima untuk data lama. Apa pun tanggalnya: stay yang telat
        // di-check-out tetap merah "LEWAT WAKTU".
        $usedTicket = fn ($query) => $query->where('is_used', true);
        $occupied = Reservation::query()
            ->with(['visitor:id,name', 'ticket'])
            ->where(function ($query) use ($usedTicket): void {
                $query->where('status', 'checked_in')
                    ->orWhereHas('ticket', $usedTicket);
            })
            ->whereNotIn('status', ['checked_out', 'cancelled'])
            ->orderBy('check_in_date')
            ->orderBy('check_in_time')
            ->get()
            ->filter($glamping)
            ->values();

        // KUNING: dipesan untuk hari/malam ini, BELUM di-scan, dan masa
        // menginapnya belum berakhir (stay same-day yang jam check-out-nya
        // lewat tidak dihitung — slot kembali bebas).
        $booked = Reservation::query()
            ->with(['visitor:id,name', 'ticket'])
            ->whereIn('status', ['paid', 'confirmed'])
            ->whereDoesntHave('ticket', $usedTicket)
            ->whereDate('check_in_date', '<=', $today)
            ->whereDate('check_out_date', '>=', $today)
            ->orderBy('check_in_date')
            ->orderBy('check_in_time')
            ->get()
            ->filter($glamping)
            ->filter(fn (Reservation $reservation): bool => Carbon::parse($reservation->check_out_date->toDateString().' '.($reservation->check_out_time ?? '23:59:59'), 'Asia/Jakarta')->greaterThan($now))
            ->values();

        $ordered = $occupied->concat($booked);

        // Waktu check-in/out adalah JAM DINDING LOKAL (WIB) — parse eksplisit
        // Asia/Jakarta (checkOutAt() model mem-parse tanpa zona →UTC, bergeser
        // 7 jam untuk perbandingan & label).
        $wallClock = fn (Reservation $r, string $field, string $timeField, string $fallback): ?Carbon => $r->{$field} === null
            ? null
            : Carbon::parse($r->{$field}->toDateString().' '.($r->{$timeField} ?? $fallback), 'Asia/Jakarta');

        $slots = [];
        for ($i = 1; $i <= max(0, $capacity); $i++) {
            $reservation = $ordered->get($i - 1);

            if ($reservation === null) {
                $slots[] = [
                    'slot' => $i,
                    'status' => 'free',
                    'guest' => null,
                    'order_code' => null,
                    'expires_at' => null,
                    'remaining' => null,
                    'checkin_label' => null,
                ];

                continue;
            }

            $isOccupied = $reservation->status === 'checked_in' || $reservation->ticket?->is_used === true;
            $checkoutAt = $wallClock($reservation, 'check_out_date', 'check_out_time', '23:59:59');
            $checkinAt = $wallClock($reservation, 'check_in_date', 'check_in_time', '00:00:00');
            $remaining = null;

            if ($checkoutAt !== null) {
                $remaining = $checkoutAt->greaterThan($now)
                    ? $this->humanizeDuration($now->diff($checkoutAt))
                    : 'LEWAT WAKTU';
            }

            $slots[] = [
                'slot' => $i,
                'status' => $isOccupied ? 'occupied' : 'booked',
                'guest' => $reservation->visitor?->name,
                'order_code' => $reservation->order_code,
                'expires_at' => $checkoutAt?->format('d M Y H:i'),
                'remaining' => $remaining,
                'checkin_label' => $checkinAt?->format('d M Y H:i'),
            ];
        }

        $occupiedCount = $occupied->count();
        $bookedCount = $booked->count();

        return [
            'slots' => $slots,
            'summary' => [
                'occupied' => $occupiedCount,
                'booked' => $bookedCount,
                'free' => max(0, $capacity - $occupiedCount - $bookedCount),
                'capacity' => $capacity,
            ],
            'generated_at' => $now->format('H:i:s'),
        ];
    }

    /**
     * Durasi ringkas Indonesia: "3 hari 2 jam", "5 jam", "20 menit".
     * (Carbon::diff() mengembalikan Carbon\CarbonInterval, bukan Illuminate-nya.)
     */
    private function humanizeDuration(CarbonInterval $interval): string
    {
        $parts = [];

        if ($interval->d > 0) {
            $parts[] = $interval->d.' hari';
        }

        if ($interval->h > 0) {
            $parts[] = $interval->h.' jam';
        }

        if ($interval->d === 0 && $interval->h === 0 && $interval->i > 0) {
            $parts[] = $interval->i.' menit';
        }

        if ($parts === [] && $interval->s > 0) {
            $parts[] = $interval->s.' detik';
        }

        return $parts === [] ? '< 1 menit' : implode(' ', $parts);
    }
}
