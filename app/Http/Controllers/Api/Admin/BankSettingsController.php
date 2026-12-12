<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankSettingsController extends Controller
{
    /**
     * Get bank payment settings (admin only).
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'bank_name' => Setting::get('payment_bank_name', ''),
            'account_number' => Setting::get('payment_account_number', ''),
            'account_holder' => Setting::get('payment_account_holder', ''),
            'manual_payment_qr_url' => Setting::get('payment_manual_qr_url', ''),
        ]);
    }

    /**
     * Update bank payment settings (admin only).
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'account_holder' => ['nullable', 'string', 'max:150'],
        ]);

        $before = [
            'bank_name' => Setting::get('payment_bank_name'),
            'account_number' => Setting::get('payment_account_number'),
            'account_holder' => Setting::get('payment_account_holder'),
        ];

        Setting::set('payment_bank_name', $validated['bank_name'] ?: null);
        Setting::set('payment_account_number', $validated['account_number'] ?: null);
        Setting::set('payment_account_holder', $validated['account_holder'] ?: null);

        $after = [
            'bank_name' => Setting::get('payment_bank_name'),
            'account_number' => Setting::get('payment_account_number'),
            'account_holder' => Setting::get('payment_account_holder'),
        ];

        AuditLogger::log('bank_settings.updated', 'Pengaturan pembayaran bank diperbarui.', null, [
            'before' => $before,
            'after' => $after,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan bank tersimpan.',
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder' => $validated['account_holder'],
        ]);
    }

    /**
     * Upload manual payment QR code.
     */
    public function uploadQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $file = $validated['qr'];
        $filename = 'payment-manual-qr-'.time().'.'.$file->extension();
        $path = $file->storeAs('public/payment', $filename);

        $url = asset('storage/payment/'.$filename);
        Setting::set('payment_manual_qr_url', $url);

        AuditLogger::log('payment_qr.uploaded', 'QR code pembayaran manual diunggah.', null, [
            'filename' => $filename,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'QR code pembayaran tersimpan.',
            'url' => $url,
        ]);
    }

    /**
     * Delete manual payment QR code.
     */
    public function deleteQr(Request $request): JsonResponse
    {
        $url = Setting::get('payment_manual_qr_url');

        if ($url) {
            Setting::set('payment_manual_qr_url', null);

            AuditLogger::log('payment_qr.deleted', 'QR code pembayaran manual dihapus.', null, [], $request);
        }

        return response()->json([
            'success' => true,
            'message' => 'QR code pembayaran dihapus.',
        ]);
    }
}
