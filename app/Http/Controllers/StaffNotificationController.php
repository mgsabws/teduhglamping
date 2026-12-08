<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi in-app untuk navbar staf — polled tiap 60 dtk dari shell
 * staf: hitungan verifikasi menunggu (untuk kasir utama) & kedatangan
 * hari ini (bahan persiapan jualan), plus daftar item teratas.
 */
class StaffNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $today = now('Asia/Jakarta')->toDateString();

        $pendingVerifications = Payment::query()
            ->with('reservation:id,order_code,total_price')
            ->where('status', 'pending')
            ->whereNotNull('proof_image')
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', ['pending', 'waiting_verification']))
            ->orderBy('updated_at')
            ->limit(5)
            ->get();

        $checkins = Reservation::query()
            ->with('visitor:id,name')
            ->whereDate('check_in_date', $today)
            ->whereIn('status', ['paid', 'confirmed', 'checked_in'])
            ->orderBy('check_in_time')
            ->limit(5)
            ->get();

        $items = [];

        foreach ($pendingVerifications as $payment) {
            $items[] = [
                'type' => 'verification',
                'label' => ($payment->reservation?->order_code ?? 'order').' · Rp '.number_format((float) ($payment->reservation?->total_price ?? 0), 0, ',', '.').' · bukti terunggah',
                'link' => route('kasir.verifikasi.index'),
            ];
        }

        foreach ($checkins as $reservation) {
            $items[] = [
                'type' => 'checkin',
                'label' => $reservation->order_code.' · '.($reservation->visitor?->name ?? 'tamu').' · check-in '.substr((string) $reservation->check_in_time, 0, 5),
                'link' => route('persiapan.index'),
            ];
        }

        return response()->json([
            'pending_verifications' => Payment::query()
                ->where('status', 'pending')
                ->whereNotNull('proof_image')
                ->whereHas('reservation', fn ($q) => $q->whereIn('status', ['pending', 'waiting_verification']))
                ->count(),
            'today_checkins' => Reservation::query()
                ->whereDate('check_in_date', $today)
                ->whereIn('status', ['paid', 'confirmed', 'checked_in'])
                ->count(),
            'items' => $items,
            'can_verify' => $request->user()?->role === User::ROLE_KASIR,
            'generated_at' => now('Asia/Jakarta')->format('H:i:s'),
        ]);
    }
}
