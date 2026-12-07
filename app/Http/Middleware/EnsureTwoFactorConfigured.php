<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel WEB wajib mengaktifkan 2FA TOTP. Admin yang belum konfigurasi
 * dialihkan ke halaman setup — tidak ada bypass untuk halaman admin.
 * Enforcement hanya di grup admin web (bukan API) — kontrol utama 2FA adalah
 * tantangan kode saat login; API bergantung pada sesi terautentikasi.
 * Role lain boleh mengaktifkan 2FA secara sukarela.
 */
class EnsureTwoFactorConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->role === User::ROLE_ADMIN && ! $user->hasTwoFactor()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => '2FA wajib diaktifkan untuk akun admin. Selesaikan pengaturan di halaman keamanan.',
                ], 403);
            }

            return redirect()->route('two-factor.setup');
        }

        return $next($request);
    }
}
