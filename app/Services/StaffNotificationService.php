<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

/**
 * Ringkasan notifikasi in-app staf (verifikasi menunggu + kedatangan
 * hari ini) — dipakai controller endpoint polling DAN view composer
 * navbar agar badge server-rendered benar di SETIAP page load
 * (termasuk seketika setelah verifikasi redirect), bukan bergantung
 * penuh pada JS polling.
 */
class StaffNotificationService
{
    /**
     * @return array{pending_verifications: int, today_checkins: int, total: int}
     */
    public function summary(): array
    {
        $pending = $this->pendingQuery()->count();
        $checkins = $this->checkinsQuery()->count();

        return [
            'pending_verifications' => $pending,
            'today_checkins' => $checkins,
            'total' => $pending + $checkins,
        ];
    }

    /**
     * @return Collection<int, Payment>
     */
    public function pendingPayments(int $limit = 5)
    {
        return $this->pendingQuery()->orderBy('updated_at')->limit($limit)->get();
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function todayCheckins(int $limit = 5)
    {
        return $this->checkinsQuery()->orderBy('check_in_time')->limit($limit)->get();
    }

    private function pendingQuery()
    {
        // Bukti terunggah (payment pending + proof) dengan reservasi masih
        // menunggu pembayaran — pola status alur upload produksi.
        return Payment::query()
            ->where('status', 'pending')
            ->whereNotNull('proof_image')
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', ['pending', 'waiting_verification']));
    }

    private function checkinsQuery()
    {
        return Reservation::query()
            ->whereDate('check_in_date', now('Asia/Jakarta')->toDateString())
            ->whereIn('status', ['paid', 'confirmed', 'checked_in']);
    }
}
