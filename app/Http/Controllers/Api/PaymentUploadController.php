<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\NotifyTelegramVerificationJob;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\AuditLogger;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentUploadController extends Controller
{
    public function __construct(protected MidtransService $midtrans) {}

    public function show(string $orderCode): JsonResponse
    {
        $reservation = Reservation::query()
            ->with(['visitor', 'unit', 'payment', 'addons.product'])
            ->where('order_code', $orderCode)
            ->first();

        if ($reservation === null) {
            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        $payment = $reservation->payment;

        return response()->json([
            'success' => true,
            'reservation' => [
                'id' => $reservation->id,
                'order_code' => $reservation->order_code,
                'visitor_name' => $reservation->visitor?->name,
                'visitor_whatsapp' => $reservation->visitor?->whatsapp_number,
                'unit_name' => $reservation->unit?->name,
                'check_in_date' => $reservation->check_in_date?->toDateString(),
                'check_out_date' => $reservation->check_out_date?->toDateString(),
                'total_price' => (float) $reservation->total_price,
                'discount_amount' => (float) $reservation->discount_amount,
                'voucher_code' => $reservation->voucher?->code,
                'status' => $reservation->status,
                'addons' => $reservation->addons->map(fn ($addon) => [
                    'product_name' => $addon->product?->name,
                    'quantity' => $addon->quantity,
                    'price' => (float) $addon->price,
                ])->values(),
            ],
            'payment' => $payment ? [
                'status' => $payment->status,
                'method' => $payment->method ?? 'manual_transfer',
                'provider' => $payment->provider,
                'payment_type' => $payment->payment_type,
                'snap_token' => $payment->snap_token,
                'snap_redirect_url' => $payment->snap_redirect_url,
                'va_number' => $payment->va_number,
                'qr_string' => $payment->qr_string,
                'verified_at' => $payment->verified_at?->toIso8601String(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'uploaded_at' => $payment->created_at?->toIso8601String(),
                'expires_at' => $payment->expires_at?->toIso8601String(),
                'has_proof' => (bool) $payment->proof_image,
            ] : null,
            'gateway' => [
                'enabled' => $this->midtrans->enabled(),
                'client_key' => $this->midtrans->clientKey(),
                'snap_js_url' => $this->midtrans->snapJsUrl(),
                'methods' => ['QRIS', 'GoPay', 'ShopeePay', 'Virtual Account (BCA/BNI/BRI/Permata)'],
            ],
            'manual' => [
                'bank' => config('services.payment.bank'),
                'account_number' => config('services.payment.account_number'),
                'account_name' => config('services.payment.account_name'),
                'whatsapp' => config('services.payment.whatsapp'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // Pola ketat: mencegah karakter path traversal saat order_code
            // dipakai sebagai folder penyimpanan file bukti.
            'order_code' => ['required', 'string', 'max:30', 'regex:/^(?:SIRES|POS)-[A-Za-z0-9]+$/'],
            // mimes eksplisit: rule "image" saja mengizinkan SVG yang dapat
            // berisi <script> (vektor XSS saat admin melihat bukti).
            'proof_image' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        $file = $request->file('proof_image');
        $path = $file->store(
            'reservations/proofs/'.$validated['order_code'],
            'private'
        );

        $outcome = DB::transaction(function () use ($validated, $path): array {
            $reservation = Reservation::query()
                ->where('order_code', $validated['order_code'])
                ->lockForUpdate()
                ->first();

            if ($reservation === null) {
                return ['code' => 404];
            }

            if (! in_array($reservation->status, ['pending', 'waiting_verification'], true)) {
                return ['code' => 409];
            }

            $existing = Payment::query()
                ->where('reservation_id', $reservation->id)
                ->lockForUpdate()
                ->first();

            // Jangan timpa transaksi gateway yang masih aktif: meng-upload bukti
            // manual akan menghapus snap_token/provider_order_id Midtrans, sehingga
            // webhook settlement berikutnya tidak bisa dicocokkan (uang masuk
            // tetapi tidak tercatat).
            $gatewayActive = $existing !== null
                && $existing->provider === 'midtrans'
                && $existing->status === 'pending'
                && ($existing->expires_at === null || $existing->expires_at->isFuture());

            if ($gatewayActive) {
                return ['code' => 409, 'gateway_active' => true];
            }

            $oldProofPath = $existing?->proof_image;
            $oldStatus = $reservation->status;

            $payment = Payment::updateOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'method' => 'manual_transfer',
                    'provider' => null,
                    'provider_order_id' => null,
                    'provider_transaction_id' => null,
                    'payment_type' => null,
                    'snap_token' => null,
                    'snap_redirect_url' => null,
                    'va_number' => null,
                    'qr_string' => null,
                    'expires_at' => null,
                    'gateway_payload' => null,
                    'proof_image' => $path,
                    'status' => 'pending',
                    'verified_at' => null,
                    'paid_at' => null,
                ]
            );

            $reservation->update(['status' => 'waiting_verification']);

            return [
                'code' => 201,
                'reservation' => $reservation,
                'payment' => $payment,
                'old_status' => $oldStatus,
                'old_proof_path' => $oldProofPath,
            ];
        });

        if ($outcome['code'] === 404) {
            Storage::disk('private')->delete($path);

            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        if ($outcome['code'] === 409) {
            Storage::disk('private')->delete($path);

            $message = ($outcome['gateway_active'] ?? false)
                ? 'Transaksi QRIS/VA otomatis masih aktif. Selesaikan pembayaran otomatis tersebut atau tunggu hingga kedaluwarsa sebelum mengunggah bukti transfer manual.'
                : 'Reservasi tidak dapat menerima bukti pembayaran pada status saat ini.';

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 409);
        }

        /** @var Reservation $reservation */
        $reservation = $outcome['reservation'];
        /** @var Payment $payment */
        $payment = $outcome['payment'];

        if (! empty($outcome['old_proof_path']) && $outcome['old_proof_path'] !== $path) {
            Storage::disk('private')->delete($outcome['old_proof_path']);
        }

        NotifyTelegramVerificationJob::dispatchSync($reservation->id);

        \Log::info('Bukti pembayaran diunggah', [
            'reservation_id' => $reservation->id,
            'order_code' => $reservation->order_code,
            'payment_id' => $payment->id,
            'status' => $payment->status,
        ]);

        AuditLogger::log(
            'payment.proof_uploaded',
            'Bukti pembayaran diunggah untuk '.$reservation->order_code,
            $reservation,
            [
                'order_code' => $reservation->order_code,
                'reservation_id' => $reservation->id,
                'payment_id' => $payment->id,
                'payment_status' => $payment->status,
                'reservation_status_from' => $outcome['old_status'],
                'reservation_status_to' => 'waiting_verification',
            ],
            $request,
            array_merge(AuditLogger::fileMeta($file), ['file_path' => $path]),
            $reservation->order_code
        );

        return response()->json([
            'success' => true,
            'payment_id' => $payment->id,
            'reservation_id' => $reservation->id,
            'status' => $payment->status,
            'message' => 'Bukti pembayaran berhasil dikirim. Menunggu verifikasi admin.',
        ], 201);
    }
}
