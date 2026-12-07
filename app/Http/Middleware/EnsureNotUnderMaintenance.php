<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/**
 * Blocks EVERYONE except the admin when maintenance mode is enabled.
 * Runs at the END of the web/api middleware groups (after session).
 */
class EnsureNotUnderMaintenance
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (! Setting::maintenanceEnabled()) {
            return $next($request);
        }

        $user = $request->user();

        if ($user !== null && $user->role === 'admin') {
            return $next($request);
        }

        // Admin boleh membuka halaman login agar bisa masuk
        if ($request->is('login')) {
            return $next($request);
        }

        // Tantangan 2FA adalah bagian dari alur autentikasi (user belum
        // terautentikasi penuh saat challenge) — tidak boleh diblokir 503.
        if ($request->is('two-factor-challenge')) {
            return $next($request);
        }

        // Webhook mesin punya autentikasi sendiri (signature SHA-512 Midtrans /
        // secret token header Telegram) dan TIDAK boleh diblokir saat
        // maintenance: notifikasi pembayaran yang ditolak 503 bisa hilang
        // setelah retry provider habis — dana masuk tetapi tidak tercatat.
        if ($request->is('api/payments/midtrans/notification', 'api/telegram/webhook')) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json([
                'success' => false,
                'status' => 'maintenance',
                'message' => Setting::maintenanceMessage(),
            ], 503);
        }

        return response()->view('maintenance', [
            'message' => Setting::maintenanceMessage(),
        ], 503);
    }
}
