<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Unit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReservationRescheduleService
{
    public function __construct(protected AvailabilityService $availability) {}

    /**
     * Geser tanggal reservasi `pending` oleh tamu sendiri.
     *
     * Durasi stay dipertahankan persis (jam masuk/keluar asli + selisih durasi),
     * sehingga harga tidak berubah (paket: harga tetap; unit: jumlah malam sama).
     * Slot pada tanggal baru dicek ulang dengan pengecualian reservasi itu sendiri
     * (pola alokasi sama seperti checkout: paket boleh pindah ke unit lain
     * bertipe sama, sewa langsung terikat unitnya).
     *
     * @return array{success: bool, message: string}
     */
    public function reschedule(Reservation $reservation, Carbon $newCheckInDate): array
    {
        return DB::transaction(function () use ($reservation, $newCheckInDate): array {
            $locked = Reservation::query()
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null || $locked->status !== 'pending') {
                return [
                    'success' => false,
                    'message' => 'Hanya reservasi yang masih menunggu pembayaran yang bisa geser tanggal. Untuk order lain, hubungi admin.',
                ];
            }

            if ($locked->unit === null) {
                return [
                    'success' => false,
                    'message' => 'Reservasi ini tidak terikat unit — hubungi admin untuk perubahan jadwal.',
                ];
            }

            $oldCheckIn = Carbon::parse($locked->check_in_date->toDateString().' '.($locked->check_in_time ?: '14:00:00'), 'Asia/Jakarta');
            $oldCheckOut = Carbon::parse($locked->check_out_date->toDateString().' '.($locked->check_out_time ?: '12:00:00'), 'Asia/Jakarta');

            $newCheckIn = Carbon::parse($newCheckInDate->toDateString().' '.$oldCheckIn->format('H:i:s'), 'Asia/Jakarta');
            // Durasi dipertahankan: diffInSeconds versi Carbon ini BERSIGN —
            // arah dari check-in ke check-out selalu positif.
            $newCheckOut = $newCheckIn->copy()->addSeconds($oldCheckIn->diffInSeconds($oldCheckOut));

            $newUnitId = $this->allocateUnit($locked, $newCheckIn, $newCheckOut);

            if ($newUnitId === null) {
                return [
                    'success' => false,
                    'message' => 'Slot penuh pada tanggal baru tersebut. Coba tanggal lain ya.',
                ];
            }

            $before = [
                'check_in_date' => $locked->check_in_date->toDateString(),
                'check_in_time' => $locked->check_in_time,
                'check_out_date' => $locked->check_out_date->toDateString(),
                'check_out_time' => $locked->check_out_time,
                'unit_id' => $locked->unit_id,
            ];

            $locked->update([
                'check_in_date' => $newCheckIn->toDateString(),
                'check_in_time' => $newCheckIn->format('H:i:s'),
                'check_out_date' => $newCheckOut->toDateString(),
                'check_out_time' => $newCheckOut->format('H:i:s'),
                'unit_id' => $newUnitId,
            ]);

            AuditLogger::log(
                'reservation.rescheduled',
                'Jadwal diubah oleh tamu: '.$locked->order_code.' → '.$newCheckIn->toDateString(),
                $locked,
                [
                    'order_code' => $locked->order_code,
                    'reason' => 'guest_self_reschedule',
                    'from' => $before,
                    'to' => [
                        'check_in_date' => $newCheckIn->toDateString(),
                        'check_in_time' => $newCheckIn->format('H:i:s'),
                        'check_out_date' => $newCheckOut->toDateString(),
                        'check_out_time' => $newCheckOut->format('H:i:s'),
                        'unit_id' => $newUnitId,
                    ],
                ],
            );

            return [
                'success' => true,
                'message' => 'Jadwal berhasil digeser ke '.$newCheckIn->translatedFormat('d F Y').' (durasi & harga sama). Lanjutkan pembayaran ya!',
            ];
        });
    }

    /**
     * Kunci slot pada jadwal baru — paket boleh berpindah ke unit lain bertipe
     * sama (pola alokasi ReservationController::store), sewa langsung tetap
     * pada unitnya. Mengembalikan id unit baru, atau null bila penuh.
     */
    protected function allocateUnit(Reservation $reservation, Carbon $newCheckIn, Carbon $newCheckOut): ?int
    {
        try {
            if ($reservation->package_id !== null) {
                foreach (Unit::query()->where('type', $reservation->unit->type)->orderBy('id')->get() as $candidate) {
                    try {
                        $unit = $this->availability->lockUnitForStay((int) $candidate->id, $newCheckIn, $newCheckOut, $reservation->id);

                        return (int) $unit->id;
                    } catch (RuntimeException) {
                        continue;
                    }
                }

                return null;
            }

            $unit = $this->availability->lockUnitForStay((int) $reservation->unit_id, $newCheckIn, $newCheckOut, $reservation->id);

            return (int) $unit->id;
        } catch (RuntimeException) {
            return null;
        }
    }
}