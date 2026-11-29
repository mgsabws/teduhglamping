<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPaymentController extends Controller
{
    public function __construct(protected PaymentService $payments)
    {
        //
    }

    public function verify(Request $request, int $id): JsonResponse
    {
        $result = $this->payments->verify($id, true, $request, 'admin_api');

        if ($result['already_processed']) {
            abort(409, 'Pembayaran sudah diproses sebelumnya.');
        }

        return response()->json([
            'success' => true,
            'reservation' => $result['reservation'],
            'message' => 'Pembayaran berhasil diverifikasi dan e-ticket sedang dikirim.',
        ]);
    }
}
