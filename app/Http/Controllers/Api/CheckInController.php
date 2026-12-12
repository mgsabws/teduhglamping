<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PosTransactionDetail;
use App\Models\Reservation;
use App\Models\ReservationAddon;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AccessDeniedException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class CheckInController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $today = now('Asia/Jakarta')->toDateString();
        $from = $validated['from'] ?? $today;
        $to = $validated['to'] ?? $today;
        $startAt = Carbon::parse($from.' 00:00:00', 'Asia/Jakarta')->utc();
        $endAt = Carbon::parse($to.' 23:59:59', 'Asia/Jakarta')->utc();
        $todayStart = Carbon::parse($today.' 00:00:00', 'Asia/Jakarta')->utc();
        $todayEnd = Carbon::parse($today.' 23:59:59', 'Asia/Jakarta')->utc();

        $checkedInToday = Ticket::query()
            ->whereBetween('used_at', [$todayStart, $todayEnd])
            ->count();

        $daily = Ticket::query()
            ->whereNotNull('used_at')
            ->whereBetween('used_at', [$startAt, $endAt])
            ->pluck('used_at')
            ->groupBy(fn (Carbon $usedAt): string => $usedAt->copy()->timezone('Asia/Jakarta')->toDateString())
            ->map(fn ($group, string $date): array => [
                'date' => $date,
                'total' => $group->count(),
            ])
            ->sortBy('date')
            ->values();

        $totalScanned = (int) $daily->sum('total');

        // Metrik gerbang (mode display): pesanan & antrean — BUKAN pendapatan
        // (permintaan owner: tampilan check-in/kasir dalam bentuk pesanan
        // online & antrean, bukan angka revenue). Tiket = qty produk kategori
        // tiket_masuk (POS + addon online).
        $posTicketQty = (int) PosTransactionDetail::query()
            ->whereHas('transaction', fn ($q) => $q->whereBetween('created_at', [$todayStart, $todayEnd]))
            ->whereHas('product', fn ($q) => $q->where('category', 'tiket_masuk'))
            ->sum('quantity');

        $onlineTicketQty = (int) ReservationAddon::query()
            ->whereHas('product', fn ($p) => $p->where('category', 'tiket_masuk'))
            ->whereHas('reservation', fn ($q) => $q->whereBetween('created_at', [$todayStart, $todayEnd]))
            ->sum('quantity');

        // Kedatangan online hari ini (check-in_date == hari ini, status
        // blocking) + antrean yang belum di-scan tiketnya.
        $arrivals = Reservation::query()
            ->with('ticket')
            ->whereIn('status', AvailabilityService::BLOCKING_STATUSES)
            ->whereDate('check_in_date', $today)
            ->get();

        $pendingCheckin = $arrivals
            ->filter(fn (Reservation $r): bool => $r->ticket === null || ! $r->ticket->is_used)
            ->count();

        return response()->json([
            'checked_in_today' => $checkedInToday,
            'total_scanned' => $totalScanned,
            'tickets_sold_today' => $posTicketQty + $onlineTicketQty,
            'orders_today' => $arrivals->count(),
            'pending_checkin' => $pendingCheckin,
            'from' => $from,
            'to' => $to,
            'daily' => $daily,
        ]);
    }

    /**
     * Persiapan harian per tanggal — apa yang harus disiapkan tim saat ada
     * tamu check-in/menginap pada tanggal D (permintaan owner, role check-in):
     * - units: unit terisi malam itu (semantik okupansi sama dengan kalender:
     *   check_in <= D < check_out; same-day/6 jam menempati hari check-in),
     *   termasuk alat_wisata (set pendakian) — digrup per unit dengan stok;
     * - addons: agregat qty produk add-on SEMUA reservasi kandidat (penghuni
     *   malam itu + kedatangan hari itu) untuk persiapan dapur/tim alat;
     * - arrivals: kedatangan tanggal D (termasuk tamu tiket-only tanpa unit).
     * Tanpa angka pendapatan — operasional murni.
     */
    public function prep(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $dateStr = isset($validated['date'])
            ? Carbon::parse($validated['date'], 'Asia/Jakarta')->toDateString()
            : now('Asia/Jakarta')->toDateString();

        $candidates = Reservation::query()
            ->with(['unit', 'visitor', 'ticket', 'addons.product'])
            ->whereIn('status', AvailabilityService::BLOCKING_STATUSES)
            ->where(function ($q) use ($dateStr): void {
                // Penghuni malam D (unit): check_in <= D <= check_out (>= agar
                // same-day ikut; clamp di PHP seperti kalender publik).
                $q->where(function ($q2) use ($dateStr): void {
                    $q2->whereNotNull('unit_id')
                        ->whereDate('check_in_date', '<=', $dateStr)
                        ->whereDate('check_out_date', '>=', $dateStr);
                })
                    // kedatangan tepat di D (termasuk tiket-only tanpa unit)
                    ->orWhere(fn ($q3) => $q3->whereDate('check_in_date', $dateStr));
            })
            ->get();

        // Unit terisi malam D (grouped per unit, dengan konteks stok).
        $stayingByUnit = [];
        $addonTotals = [];

        foreach ($candidates as $reservation) {
            $inDate = $reservation->check_in_date?->toDateString();
            $outDate = $reservation->check_out_date?->toDateString();

            // Add-on dari SEMUA kandidat (penghuni + kedatangan) — bahan yang
            // perlu disiapkan tim untuk tanggal itu.
            foreach ($reservation->addons as $addon) {
                $name = $addon->product?->name ?? ('Produk #'.$addon->product_id);
                $addonTotals[$name] = ($addonTotals[$name] ?? 0) + (int) $addon->quantity;
            }

            if ($reservation->unit_id === null || $inDate === null || $outDate === null) {
                continue;
            }

            // Clamp same-day (tenda harian/6 jam) & data terbalik: menempati
            // malam tanggal check-in.
            $effOut = $outDate > $inDate ? $outDate : Carbon::parse($inDate)->addDay()->toDateString();
            if ($inDate <= $dateStr && $dateStr < $effOut) {
                $stayingByUnit[$reservation->unit_id][] = $reservation;
            }
        }

        ksort($addonTotals);
        $addons = [];
        foreach ($addonTotals as $name => $qty) {
            $addons[] = ['name' => $name, 'qty' => $qty];
        }

        $units = [];
        foreach ($stayingByUnit as $unitId => $group) {
            $unit = $group[0]->unit;
            $units[] = [
                'name' => $unit?->name ?? ('Unit #'.$unitId),
                'type' => $unit?->type,
                'booked' => count($group),
                'stock' => (int) ($unit?->stock ?? 0),
            ];
        }
        usort($units, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        // Rincian per reservasi yang MENGINAP malam D — siapa pakai unit
        // apa, durasi (6 jam / menginap), add-on masing-masing, sudah masuk
        // atau belum. Petugas menyiapkan unit & bahan per tamu dari daftar ini.
        $staying = [];
        foreach ($stayingByUnit as $group) {
            foreach ($group as $reservation) {
                $rowAddons = $reservation->addons
                    ->map(fn (ReservationAddon $a): array => [
                        'name' => $a->product?->name ?? 'Produk',
                        'qty' => (int) $a->quantity,
                    ])
                    ->values()
                    ->all();

                $staying[] = [
                    'order_code' => $reservation->order_code,
                    'visitor_name' => $reservation->visitor?->name,
                    'unit_name' => $reservation->package_name ?: ($reservation->unit?->name ?? 'Unit'),
                    'unit_type' => $reservation->unit?->type,
                    'duration' => $reservation->package_duration_hours ? $reservation->package_duration_hours.' jam' : 'Menginap',
                    'check_in_time' => $reservation->check_in_time ? substr($reservation->check_in_time, 0, 5) : null,
                    'checked_in' => $reservation->ticket?->is_used === true,
                    'status' => $reservation->status,
                    'addons' => $rowAddons,
                    'addon_total' => array_sum(array_column($rowAddons, 'qty')),
                ];
            }
        }
        usort($staying, fn (array $a, array $b): int => strcmp((string) $a['check_in_time'], (string) $b['check_in_time']));

        $arrivals = $candidates
            ->filter(fn (Reservation $r): bool => $r->check_in_date?->toDateString() === $dateStr)
            ->sortBy(fn (Reservation $r): string => (string) ($r->check_in_time ?? '00:00'))
            ->values()
            ->map(fn (Reservation $r): array => [
                'order_code' => $r->order_code,
                'visitor_name' => $r->visitor?->name,
                'unit_name' => $r->package_name ?: ($r->unit?->name ?: 'Tiket Masuk'),
                'duration' => $r->package_duration_hours ? $r->package_duration_hours.' jam' : 'Menginap',
                'status' => $r->status,
                'checked_in' => $r->ticket?->is_used === true,
            ]);

        return response()->json([
            'date' => $dateStr,
            'units' => $units,
            'addons' => $addons,
            'arrivals' => $arrivals,
            'staying' => $staying,
        ]);
    }

    /**
     * Pesanan online & antrean check-in — panel petugas gerbang (pengganti
     * daftar tamu hari ini): SEMUA reservasi aktif dengan check-in hari ini
     * atau mendatang, dikelompokkan per antrean:
     * - menunggu_verifikasi: pembayaran belum terverifikasi (pending /
     *   waiting_verification);
     * - siap_checkin: terverifikasi (paid/confirmed) belum di-scan;
     * - sudah_masuk: tiket sudah di-scan check-in.
     * Tanpa angka pendapatan — keuangan adalah wilayah admin/kasir.
     */
    public function orders(Request $request): JsonResponse
    {
        $today = now('Asia/Jakarta')->toDateString();

        $reservations = Reservation::query()
            ->with(['visitor', 'unit', 'ticket'])
            ->whereIn('status', AvailabilityService::BLOCKING_STATUSES)
            ->whereDate('check_in_date', '>=', $today)
            ->orderBy('check_in_date')
            ->orderBy('check_in_time')
            ->get();

        $isCheckedIn = fn (Reservation $r): bool => $r->ticket?->is_used === true;

        $row = fn (Reservation $r): array => [
            'order_code' => $r->order_code,
            'visitor_name' => $r->visitor?->name,
            'unit_name' => $r->package_name ?: ($r->unit?->name ?: 'Tiket Masuk'),
            'check_in_date' => $r->check_in_date?->toDateString(),
            'check_in_time' => $r->check_in_time ? substr($r->check_in_time, 0, 5) : null,
            'status' => $r->status,
            'checked_in' => $isCheckedIn($r),
        ];

        $groups = [
            'menunggu_verifikasi' => $reservations
                ->whereIn('status', ['pending', 'waiting_verification'])
                ->map($row)->values(),
            'siap_checkin' => $reservations
                ->filter(fn (Reservation $r): bool => ! $isCheckedIn($r) && ! in_array($r->status, ['pending', 'waiting_verification'], true))
                ->map($row)->values(),
            'sudah_masuk' => $reservations
                ->filter($isCheckedIn)
                ->map($row)->values(),
        ];

        return response()->json([
            'date' => $today,
            'summary' => [
                'menunggu_verifikasi' => $groups['menunggu_verifikasi']->count(),
                'siap_checkin' => $groups['siap_checkin']->count(),
                'sudah_masuk' => $groups['sudah_masuk']->count(),
                'total' => $reservations->count(),
            ],
            'groups' => $groups,
        ]);
    }

    /**
     * Batal check-in (scan salah / tamu batal) — kembalikan tiket ke belum
     * terpakai. Status reservasi confirmed dikembalikan ke paid (transisi
     * check-in), check_in_time dibiarkan sebagai jejak historis. Diaudit.
     */
    public function undo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_code' => ['required_without:hash', 'string', 'max:64'],
            'hash' => ['required_without:order_code', 'string', 'size:64'],
        ]);

        $ticket = $this->findTicket($validated, true);

        if ($ticket === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket/reservasi tidak ditemukan.',
            ], 404);
        }

        try {
            Gate::authorize('validate', $ticket);
        } catch (AccessDeniedException) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak membatalkan check-in.',
            ], 403);
        }

        if (! $ticket->is_used) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket ini tidak dalam status check-in.',
            ], 422);
        }

        $reservation = DB::transaction(function () use ($ticket) {
            $locked = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->first();

            $locked->update(['is_used' => false, 'used_at' => null]);

            $reservation = $locked->reservation()->lockForUpdate()->first();
            if ($reservation !== null && $reservation->status === 'confirmed') {
                $reservation->update(['status' => 'paid']);
            }

            return $reservation?->fresh(['visitor']);
        });

        AuditLogger::log(
            'checkin.undone',
            'Check-in dibatalkan: '.($reservation?->order_code ?? ('tiket #'.$ticket->id)),
            $reservation ?: $ticket,
            [
                'ticket_id' => $ticket->id,
                'reservation_id' => $reservation?->id,
                'order_code' => $reservation?->order_code,
            ],
            $request,
            null,
            $reservation?->order_code
        );

        return response()->json([
            'success' => true,
            'message' => 'Check-in dibatalkan — tiket kembali bisa discan.',
            'reservation' => $reservation ? [
                'order_code' => $reservation->order_code,
                'visitor_name' => $reservation->visitor?->name,
            ] : null,
        ]);
    }

    /**
     * Cari tiket dari payload {hash} atau {order_code}.
     */
    private function findTicket(array $validated, bool $lock = false): ?Ticket
    {
        $query = Ticket::query();

        if (! empty($validated['hash'])) {
            $query->where('unique_hash_sha256', $validated['hash']);
        } else {
            $query->whereHas('reservation', fn ($q) => $q->where('order_code', trim((string) $validated['order_code'])));
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'hash' => ['required_without:order_code', 'string', 'size:64'],
            'order_code' => ['required_without:hash', 'string', 'max:64'],
        ], [
            'hash.size' => 'Kode tiket harus 64 karakter.',
            'order_code.required_without' => 'Kode order atau hash tiket wajib diisi.',
        ]);

        $hash = $validated['hash'] ?? null;
        $orderCode = isset($validated['order_code']) ? trim($validated['order_code']) : null;
        $now = now();

        try {
            $result = DB::transaction(function () use ($hash, $orderCode, $now) {
                $ticket = $this->findTicket(['hash' => $hash, 'order_code' => $orderCode], true);

                if ($ticket === null) {
                    return ['ok' => null, 'ticket' => null, 'conflict' => false]; // Forged / nonexistent hash
                }

                // Authorization: hanya petugas check-in yang boleh memvalidasi tiket
                Gate::authorize('validate', $ticket);

                if ($ticket->is_used) {
                    return ['ok' => 'used', 'ticket' => $ticket, 'conflict' => false];
                }

                $reservation = $ticket->reservation()->with('unit')->lockForUpdate()->first();

                // Guard status: tiket hanya valid untuk reservasi lunas/terkonfirmasi.
                // Pembayaran yang dibatalkan (refund/tolak) TIDAK boleh lolos
                // check-in meski QR tiketnya masih ada — e-ticket publik sudah
                // memblokir reservasi cancelled, scanner harus konsisten.
                if ($reservation === null || ! in_array($reservation->status, Reservation::PAID_STATUSES, true)) {
                    return [
                        'ok' => 'invalid_status',
                        'ticket' => $ticket,
                        'reservation' => $reservation,
                        'conflict' => false,
                        'message' => $reservation === null
                            ? 'Data reservasi tidak lengkap — tiket tidak valid untuk check-in. Hubungi admin.'
                            : ($reservation->status === 'cancelled'
                                ? 'Reservasi '.$reservation->order_code.' telah DIBATALKAN — tiket tidak valid untuk check-in. Hubungi admin.'
                                : 'Reservasi '.$reservation->order_code.' belum lunas/terverifikasi — check-in ditolak.'),
                    ];
                }

                // Tanggal scan WAJIB sama dengan tanggal check-in yang dipesan
                // (hari kalender WIB). Tiket yang dipesan untuk tanggal lain
                // ditolak — baik dipindai lebih awal maupun setelahnya.
                // Tiket walk-in (tanpa reservasi) tidak terkena aturan ini.
                $bookingDate = $reservation->check_in_date?->toDateString();
                $scanDate = $now->copy()->timezone('Asia/Jakarta')->toDateString();
                if ($bookingDate !== null && $scanDate !== $bookingDate) {
                    return [
                        'ok' => 'wrong_date',
                        'ticket' => $ticket,
                        'reservation' => $reservation,
                        'conflict' => false,
                        'booking_date' => $bookingDate,
                        'scan_date' => $scanDate,
                        'message' => 'Check-in ditolak: reservasi '.$reservation->order_code
                            .' dipesan untuk tanggal '.$bookingDate
                            .'. Pemindaian hanya berlaku pada tanggal pemesanan (hari ini: '.$scanDate.').',
                    ];
                }

                // Waktu mulai = saat scan; selesai = mulai + durasi paket (sistem). Cegah bentrok jika jam tsb masih terpakai.
                $actualIn = $now->copy()->timezone('Asia/Jakarta');
                $actualOut = null;
                if ($reservation && $reservation->package_duration_hours) {
                    $actualOut = $actualIn->copy()->addHours((int) $reservation->package_duration_hours);
                } elseif ($reservation) {
                    $actualOut = $reservation->checkOutAt();
                }

                if ($reservation && $reservation->unit_id && $actualOut) {
                    $availability = app(AvailabilityService::class);
                    try {
                        $availability->lockUnitForStay((int) $reservation->unit_id, $actualIn, $actualOut, (int) $reservation->id);
                    } catch (RuntimeException $e) {
                        return ['ok' => null, 'ticket' => $ticket, 'conflict' => true, 'message' => $e->getMessage()];
                    }
                }

                $ticket->update(['is_used' => true, 'used_at' => $now]);

                if ($reservation && $reservation->check_in_date) {
                    $updates = ['check_in_time' => $actualIn->format('H:i:s')];
                    if ($actualOut) {
                        $updates['check_out_date'] = $actualOut->toDateString();
                        $updates['check_out_time'] = $actualOut->format('H:i:s');
                    }
                    $reservation->update($updates);
                }

                // Lifecycle: kedatangan tamu (check-in) menyelesaikan reservasi
                // online — paid → confirmed, sejajar dengan semantik POS walk-in.
                if ($reservation !== null && $reservation->status === 'paid') {
                    $reservation->update(['status' => 'confirmed']);
                }

                return ['ok' => true, 'ticket' => $ticket->fresh(['reservation.visitor', 'reservation.unit']), 'conflict' => false];
            });
        } catch (AccessDeniedException $e) {
            // Gate::authorize (TicketPolicy) menolak — ini bukan error sistem,
            // jangan balas 500 yang menyesatkan petugas.
            \Log::warning('Check-in ditolak oleh policy', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak untuk memvalidasi tiket.',
            ], 403);
        } catch (\Throwable $e) {
            \Log::error('Gagal memproses check-in', ['hash' => $hash, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses check-in. Coba lagi.',
            ], 500);
        }

        if (! empty($result['conflict'])) {
            AuditLogger::log(
                'checkin.conflict',
                'Check-in konflik/bentrok: '.($result['ticket']?->reservation?->order_code ?? 'unknown'),
                $result['ticket'] ?? null,
                ['message' => $result['message'] ?? null, 'hash_present' => true],
                $request
            );

            return response()->json([
                'success' => false,
                'status' => 'conflict',
                'message' => $result['message'] ?? 'Unit/glamping sedang digunakan pada jam tersebut.',
            ], 409);
        }

        if ($result['ok'] === true) {
            /** @var Ticket $ticket */
            $ticket = $result['ticket'];
            $reservation = $ticket->reservation;

            \Log::info('Check-in tiket berhasil', [
                'ticket_id' => $ticket->id,
                'reservation_id' => $reservation?->id,
                'order_code' => $reservation?->order_code,
                'used_at' => $ticket->used_at?->toIso8601String(),
            ]);

            AuditLogger::log(
                'checkin.valid',
                'Check-in berhasil untuk '.($reservation?->order_code ?? ('tiket #'.$ticket->id)),
                $reservation ?: $ticket,
                [
                    'ticket_id' => $ticket->id,
                    'reservation_id' => $reservation?->id,
                    'order_code' => $reservation?->order_code,
                    'used_at' => $ticket->used_at?->toIso8601String(),
                ],
                $request,
                null,
                $reservation?->order_code
            );

            return response()->json([
                'success' => true,
                'status' => 'valid',
                'message' => 'Check-in berhasil. Tiket valid.',
                'ticket' => [
                    'id' => $ticket->id,
                    'is_used' => $ticket->is_used,
                    'used_at' => $ticket->used_at?->toIso8601String(),
                ],
                'reservation' => $reservation ? [
                    'id' => $reservation->id,
                    'order_code' => $reservation->order_code,
                    'visitor_name' => $reservation->visitor?->name,
                    'unit_name' => $reservation->unit?->name,
                    'check_in_date' => $reservation->check_in_date?->format('Y-m-d'),
                    'check_in_time' => $reservation->check_in_time ? substr($reservation->check_in_time, 0, 5) : null,
                    'check_out_date' => $reservation->check_out_date?->format('Y-m-d'),
                    'check_out_time' => $reservation->check_out_time ? substr($reservation->check_out_time, 0, 5) : null,
                ] : null,
            ]);
        }

        if ($result['ok'] === 'used') {
            $ticket = $result['ticket'];
            $reservation = $ticket?->reservation()->with(['visitor', 'unit'])->first();

            if ($ticket) {
                AuditLogger::log(
                    'checkin.used',
                    'Tiket sudah digunakan: '.($reservation?->order_code ?? ('tiket #'.$ticket->id)),
                    $reservation ?: $ticket,
                    [
                        'ticket_id' => $ticket->id,
                        'reservation_id' => $reservation?->id,
                        'order_code' => $reservation?->order_code,
                        'used_at' => $ticket->used_at?->toIso8601String(),
                    ],
                    $request,
                    null,
                    $reservation?->order_code
                );
            }

            return response()->json([
                'success' => false,
                'status' => 'used',
                'message' => 'Tiket sudah digunakan.',
                'ticket' => $ticket ? [
                    'id' => $ticket->id,
                    'is_used' => $ticket->is_used,
                    'used_at' => $ticket->used_at?->toIso8601String(),
                ] : null,
                'reservation' => $reservation ? [
                    'id' => $reservation->id,
                    'order_code' => $reservation->order_code,
                    'visitor_name' => $reservation->visitor?->name,
                    'unit_name' => $reservation->unit?->name,
                    'check_in_date' => $reservation->check_in_date?->format('Y-m-d'),
                    'check_in_time' => $reservation->check_in_time ? substr($reservation->check_in_time, 0, 5) : null,
                    'check_out_date' => $reservation->check_out_date?->format('Y-m-d'),
                    'check_out_time' => $reservation->check_out_time ? substr($reservation->check_out_time, 0, 5) : null,
                ] : null,
            ], 409);
        }

        if ($result['ok'] === 'wrong_date') {
            /** @var Ticket $ticket */
            $ticket = $result['ticket'];
            /** @var Reservation $reservation */
            $reservation = $result['reservation'];

            AuditLogger::log(
                'checkin.rejected',
                'Check-in ditolak (di luar tanggal pemesanan): '.$reservation->order_code,
                $reservation,
                [
                    'ticket_id' => $ticket->id,
                    'reservation_id' => $reservation->id,
                    'order_code' => $reservation->order_code,
                    'booking_date' => $result['booking_date'],
                    'scan_date' => $result['scan_date'],
                    'message' => $result['message'],
                ],
                $request,
                null,
                $reservation->order_code
            );

            return response()->json([
                'success' => false,
                'status' => 'invalid_date',
                'message' => $result['message'],
            ], 409);
        }

        if ($result['ok'] === 'invalid_status') {
            /** @var Ticket $ticket */
            $ticket = $result['ticket'];
            // Reservasi diambil dari hasil (sudah di-load dalam transaksi) —
            // hindari lazy-load relation di luar closure.
            $reservation = $result['reservation'];

            // Jejak audit: percobaan check-in tiket yang reservasinya batal /
            // belum lunas — penting untuk investigasi gerbang.
            AuditLogger::log(
                'checkin.rejected',
                'Check-in ditolak (status reservasi): '.($reservation?->order_code ?? ('tiket #'.$ticket->id)),
                $reservation ?: $ticket,
                [
                    'ticket_id' => $ticket->id,
                    'reservation_id' => $reservation?->id,
                    'order_code' => $reservation?->order_code,
                    'reservation_status' => $reservation?->status,
                    'message' => $result['message'],
                ],
                $request,
                null,
                $reservation?->order_code
            );

            return response()->json([
                'success' => false,
                'status' => 'invalid',
                'message' => $result['message'],
            ], 409);
        }

        return response()->json([
            'success' => false,
            'status' => 'invalid',
            'message' => $orderCode !== null && Reservation::query()->where('order_code', $orderCode)->exists()
                ? 'Reservasi '.$orderCode.' belum memiliki e-ticket — hubungi admin untuk kirim ulang e-tiket.'
                : 'Tiket tidak ditemukan atau tidak valid.',
        ], 404);
    }
}
