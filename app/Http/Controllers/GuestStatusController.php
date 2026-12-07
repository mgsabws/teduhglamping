<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class GuestStatusController extends Controller
{
    public function __invoke(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'order_code' => ['required', 'string', 'max:64'],
        ]);

        $reservation = Reservation::where('order_code', $request->order_code)
            ->with(['visitor', 'payment', 'unit'])
            ->first();

        if (! $reservation) {
            return response()->json([
                'message' => 'Order code tidak ditemukan.',
            ], 404);
        }

        $reservation->loadMissing(['ticket', 'review']);

        // Jaminan: reservasi lunas selalu punya e-ticket QR meskipun dibuat sebelum fitur ini ada.
        if (in_array($reservation->status, Reservation::PAID_STATUSES, true) && $reservation->ticket === null) {
            $reservation->setRelation('ticket', $reservation->ensureTicket());
        }

        $payment = $reservation->payment;

        // Bukti pembayaran tersimpan di disk private; hanya bisa diakses lewat URL bertanda tangan.
        $proofUrl = $payment !== null && $payment->proof_image
            ? URL::temporarySignedRoute('storage.local', now()->addHour(), ['path' => $payment->proof_image], absolute: false)
            : null;

        return response()->json([
            'reservation' => [
                'order_code' => $reservation->order_code,
                'status' => $reservation->status,
                'check_in_date' => $reservation->check_in_date?->toDateString(),
                'check_in_time' => $reservation->check_in_time,
                'check_out_date' => $reservation->check_out_date?->toDateString(),
                'check_out_time' => $reservation->check_out_time,
                'total_price' => $reservation->total_price,
                'updated_at' => $reservation->updated_at?->toIso8601String(),
                'visitor' => $reservation->visitor ? [
                    'name' => $reservation->visitor->name,
                ] : null,
                'unit' => $reservation->unit ? [
                    'name' => $reservation->unit->name,
                ] : null,
            ],
            'payment' => $payment ? [
                'status' => $payment->status,
                'method' => $payment->method,
                'payment_type' => $payment->payment_type,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'verified_at' => $payment->verified_at?->toIso8601String(),
            ] : null,
            'proof_url' => $proofUrl,
            'ticket' => $reservation->ticket ? [
                'unique_hash_sha256' => $reservation->ticket->unique_hash_sha256,
                'is_used' => $reservation->ticket->is_used,
                'used_at' => $reservation->ticket->used_at?->toIso8601String(),
            ] : null,
            'can_review' => $reservation->status === 'checked_out' || $reservation->ticket?->is_used === true,
            'rebook_url' => $reservation->unit_id !== null
                ? route('checkout').'?unit_id='.$reservation->unit_id
                : route('checkout').'?tab=tiket',
            'review' => $reservation->review ? [
                'rating' => $reservation->review->rating,
                'comment' => $reservation->review->comment,
                'created_at' => $reservation->review->created_at?->toIso8601String(),
            ] : null,
        ]);
    }
}
