<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CredentialsController extends Controller
{
    /**
     * Ambil semua credentials yang tersimpan (untuk admin).
     * Sensitive values tidak di-mask karena admin perlu lihat nilai asli untuk edit.
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'midtrans' => [
                'enabled' => Setting::get('midtrans_enabled', '1') === '1',
                'server_key' => Setting::get('midtrans_server_key', ''),
                'client_key' => Setting::get('midtrans_client_key', ''),
                'is_production' => Setting::get('midtrans_is_production', '0') === '1',
            ],
            'fonnte' => [
                'token' => Setting::get('fonnte_api_token', ''),
            ],
            'telegram' => [
                'bot_token' => Setting::get('telegram_bot_token', ''),
                'chat_id' => Setting::get('telegram_chat_id', ''),
            ],
        ]);
    }

    /**
     * Update credentials (admin only).
     * Hanya update field yang dikirim (partial update).
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'midtrans.enabled' => ['sometimes', 'boolean'],
            'midtrans.server_key' => ['sometimes', 'nullable', 'string', 'max:200'],
            'midtrans.client_key' => ['sometimes', 'nullable', 'string', 'max:200'],
            'midtrans.is_production' => ['sometimes', 'boolean'],
            'fonnte.token' => ['sometimes', 'nullable', 'string', 'max:200'],
            'telegram.bot_token' => ['sometimes', 'nullable', 'string', 'max:200'],
            'telegram.chat_id' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $updated = [];

        if (isset($validated['midtrans'])) {
            if (array_key_exists('enabled', $validated['midtrans'])) {
                Setting::set('midtrans_enabled', $validated['midtrans']['enabled'] ? '1' : '0');
                $updated[] = 'midtrans_enabled';
            }
            if (array_key_exists('server_key', $validated['midtrans'])) {
                Setting::set('midtrans_server_key', $validated['midtrans']['server_key'] ?: null);
                $updated[] = 'midtrans_server_key';
            }
            if (array_key_exists('client_key', $validated['midtrans'])) {
                Setting::set('midtrans_client_key', $validated['midtrans']['client_key'] ?: null);
                $updated[] = 'midtrans_client_key';
            }
            if (array_key_exists('is_production', $validated['midtrans'])) {
                Setting::set('midtrans_is_production', $validated['midtrans']['is_production'] ? '1' : '0');
                $updated[] = 'midtrans_is_production';
            }
        }

        if (isset($validated['fonnte']['token'])) {
            Setting::set('fonnte_api_token', $validated['fonnte']['token'] ?: null);
            $updated[] = 'fonnte_api_token';
        }

        if (isset($validated['telegram'])) {
            if (array_key_exists('bot_token', $validated['telegram'])) {
                Setting::set('telegram_bot_token', $validated['telegram']['bot_token'] ?: null);
                $updated[] = 'telegram_bot_token';
            }
            if (array_key_exists('chat_id', $validated['telegram'])) {
                Setting::set('telegram_chat_id', $validated['telegram']['chat_id'] ?: null);
                $updated[] = 'telegram_chat_id';
            }
        }

        if (! empty($updated)) {
            AuditLogger::log('credentials.updated', 'Credentials diperbarui.', null, [
                'fields' => $updated,
            ], $request);
        }

        return response()->json([
            'success' => true,
            'message' => 'Credentials tersimpan.',
            'updated_fields' => $updated,
        ]);
    }
}
