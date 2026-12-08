<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StaffNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi in-app untuk navbar staf — polled tiap 20 dtk dari shell
 * staf: hitungan verifikasi menunggu (untuk kasir utama) & kedatangan
 * hari ini (bahan persiapan jualan), plus daftar item teratas.
 * Badge juga server-rendered via view composer (lihat
 * StaffNotificationService) supaya benar seketika di setiap page load.
 */
class StaffNotificationController extends Controller
{
    public function __construct(private readonly StaffNotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $pending = $this->notifications->pendingPayments();
        $checkins = $this->notifications->todayCheckins();

        $items = [];

        foreach ($pending as $payment) {
            $items[] = [
                'type' => 'verification',
                'label' => ($payment->reservation?->order_code ?? 'order').' · Rp '.number_format((float) ($payment->reservation?->total_price ?? 0), 0, ',', '.').' · bukti terunggah',
                'link' => route('kasir.verifikasi.index'),
            ];
        }

        foreach ($checkins as $reservation) {
            // PRIVASI: notifikasi tidak memuat data pribadi tamu (nama/HP) —
            // cukup kode order + jam; detail ada di halaman Persiapan.
            $items[] = [
                'type' => 'checkin',
                'label' => $reservation->order_code.' · check-in '.substr((string) $reservation->check_in_time, 0, 5),
                'link' => route('persiapan.index'),
            ];
        }

        $summary = $this->notifications->summary();

        return response()
            ->json([
                'pending_verifications' => $summary['pending_verifications'],
                'today_checkins' => $summary['today_checkins'],
                'items' => $items,
                'can_verify' => $request->user()?->role === User::ROLE_KASIR,
                'generated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ])
            // Jangan di-cache CDN/browser — angka harus segar tiap poll.
            ->header('Cache-Control', 'no-store, max-age=0');
    }
}
