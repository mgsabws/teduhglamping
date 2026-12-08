<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PosTransaction;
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

        // Metrik gerbang (mode display): tiket terjual & omzet hari ini.
        // Tiket = qty produk kategori tiket_masuk (POS + addon online);
        // omzet = transaksi POS + pembayaran online terverifikasi.
        $posTicketQty = (int) PosTransactionDetail::query()
            ->whereHas('transaction', fn ($q) => $q->whereBetween('created_at', [$todayStart, $todayEnd]))
            ->whereHas('product', fn ($q) => $q->where('category', 'tiket_masuk'))
            ->sum('quantity');

        $onlineTicketQty = (int) ReservationAddon::query()
            ->whereHas('product', fn ($p) => $p->where('category', 'tiket_masuk'))
            ->whereHas('reservation', fn ($q) => $q->whereBetween('created_at', [$todayStart, $todayEnd]))
            ->sum('quantity');

        $posRevenue = (float) PosTransaction::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('total_amount');

        $onlineRevenue = (float) Payment::query()
            ->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
            ->where('payments.status', 'verified')
            ->whereBetween('payments.verified_at', [$todayStart, $todayEnd])
            ->sum('reservations.total_price');

        return response()->json([
            'checked_in_today' => $checkedInToday,
            'total_scanned' => $totalScanned,
            'tickets_sold_today' => $posTicketQty + $onlineTicketQty,
            'revenue_today' => $posRevenue + $onlineRevenue,
            'from' => $from,
            'to' => $to,
            'daily' => $daily,
        ]);
    }

    /**
     * Daftar reservasi yang dijadwalkan check-in HARI INI (hadir/belum) —
     * panel petugas gerbang.
     */
    public function todayList(Request $request): JsonResponse
    {
        $today = now('Asia/Jakarta')->toDateString();

        $reservations = Reservation::query()
            ->with(['visitor', 'unit', 'ticket'])
            ->whereDate('check_in_date', $today)
            ->whereIn('status', Reservation::PAID_STATUSES)
            ->orderBy('check_in_time')
            ->get();

        $data = $reservations->map(fn (Reservation $r): array => [
            'order_code' => $r->order_code,
            'visitor_name' => $r->visitor?->name,
            'unit_name' => $r->package_name ?: ($r->unit?->name ?: 'Tiket Masuk'),
            'check_in_time' => $r->check_in_time ? substr($r->check_in_time, 0, 5) : null,
            'status' => $r->status,
            'checked_in' => $r->ticket?->is_used === true,
        ])->values();

        $checkedIn = $data->where('checked_in', true)->count();

        return response()->json([
            'date' => $today,
            'summary' => [
                'total' => $data->count(),
                'checked_in' => $checkedIn,
                'pending' => $data->count() - $checkedIn,
            ],
            'data' => $data,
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
