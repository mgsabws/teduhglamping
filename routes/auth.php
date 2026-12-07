<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/login', fn () => view('auth.login'))->name('login');

/**
 * Halaman tujuan per role setelah login.
 */
$roleHome = fn (User $user): string => match ($user->role) {
    User::ROLE_ADMIN => '/admin',
    User::ROLE_KASIR => '/pos',
    User::ROLE_KASIR_MAKANAN => '/kasir-makanan',
    User::ROLE_CHECKIN => '/checkin',
    default => '/',
};

/**
 * User yang sedang menuntaskan tantangan 2FA (flag di session, belum
 * terautentikasi penuh). Flag kedaluwarsa setelah 5 menit.
 */
$pendingUser = function (Request $request): ?User {
    $userId = $request->session()->get('2fa.user_id');
    $expiresAt = $request->session()->get('2fa.expires_at');

    if (! $userId || ! $expiresAt || now()->timestamp > (int) $expiresAt) {
        $request->session()->forget(['2fa.user_id', '2fa.expires_at']);

        return null;
    }

    return User::query()->find($userId);
};

Route::middleware('throttle:login')->post('/login', function (Request $request) use ($roleHome) {
    $credentials = $request->validate([
        'email' => ['required', 'string', 'email:rfc', 'max:255'],
        'password' => ['required', 'string', 'max:255'],
    ]);

    $attemptedEmail = Str::lower(trim((string) $credentials['email']));

    // Look up user BEFORE attempt: akun dengan 2FA tidak boleh mendapat
    // cookie "remember me" — remember cookie dapat melewati tantangan 2FA
    // pada kunjungan berikutnya.
    $existingUser = User::query()->where('email', $attemptedEmail)->first();
    $requiresTwoFactor = $existingUser !== null && $existingUser->hasTwoFactor();

    if (Auth::attempt($credentials, $request->boolean('remember') && ! $requiresTwoFactor)) {
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        if (Setting::maintenanceEnabled() && $user->role !== User::ROLE_ADMIN) {
            AuditLogger::log(
                'auth.login.blocked',
                'Login ditolak: maintenance aktif untuk non-admin.',
                $user,
                ['email' => $attemptedEmail, 'reason' => 'maintenance'],
                $request
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'SIRESTEDUH sedang dalam perbaikan. Hanya admin yang dapat masuk saat ini.',
            ])->onlyInput('email');
        }

        // 2FA aktif: jangan selesaikan login di sini — arahkan ke tantangan
        // kode. User belum terautentikasi penuh sampai kode TOTP/pemulihan valid.
        if ($requiresTwoFactor) {
            $intendedUrl = $request->session()->get('url.intended');
            $userId = $user->id;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $request->session()->put([
                '2fa.user_id' => $userId,
                '2fa.expires_at' => now()->addMinutes(5)->getTimestamp(),
            ]);

            if (filled($intendedUrl)) {
                $request->session()->put('url.intended', $intendedUrl);
            }

            AuditLogger::log(
                'auth.login.awaiting_2fa',
                'Password benar: '.$user->name.' ('.$user->role.') — menunggu kode 2FA.',
                $user,
                ['email' => $user->email, 'role' => $user->role],
                $request
            );

            return redirect()->route('two-factor.challenge');
        }

        AuditLogger::log(
            'auth.login.success',
            'Login berhasil: '.$user->name.' ('.$user->role.').',
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        return redirect()->intended($roleHome($user));
    }

    AuditLogger::log(
        'auth.login.failed',
        'Login gagal: kredensial tidak valid.',
        null,
        ['email' => $attemptedEmail, 'reason' => 'invalid_credentials'],
        $request
    );

    return back()->withErrors([
        'email' => 'Email atau password salah.',
    ])->onlyInput('email');
});

// ---------------------------------------------------------------------------
// Tantangan 2FA (setelah password benar, sebelum sesi penuh dibuat)
// ---------------------------------------------------------------------------

Route::get('/two-factor-challenge', function (Request $request) use ($pendingUser) {
    $user = $pendingUser($request);

    if ($user === null) {
        return redirect()->route('login');
    }

    return view('auth.two-factor-challenge', ['userName' => $user->name]);
})->name('two-factor.challenge');

Route::post('/two-factor-challenge', function (Request $request) use ($pendingUser, $roleHome) {
    /** @var TotpService $totp */
    $totp = app(TotpService::class);

    $user = $pendingUser($request);

    if ($user === null) {
        return redirect()->route('login')->withErrors([
            'code' => 'Sesi verifikasi berakhir. Silakan login ulang.',
        ]);
    }

    $validated = $request->validate([
        'code' => ['required', 'string', 'max:20'],
    ]);

    $code = preg_replace('/\s+/', '', $validated['code']);
    // Normalisasi untuk kode pemulihan: pertahankan alfanumerik kedua kasus,
    // buang pemisah (dash/spasi), lalu kapital — samakan bentuk dengan hash
    // yang disimpan saat setup (toleran cara input user).
    $normalizedCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $code));

    $totpValid = filled($user->two_factor_secret)
        && $totp->isValidCode((string) $user->two_factor_secret, $code);

    $recoveryValid = false;
    $remainingRecoveryCodes = [];

    if (! $totpValid) {
        $codes = $user->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $hash) {
            if (Hash::check($normalizedCode, $hash)) {
                unset($codes[$index]);
                $remainingRecoveryCodes = array_values($codes);
                $user->two_factor_recovery_codes = $remainingRecoveryCodes;
                $recoveryValid = true;

                break;
            }
        }
    }

    if (! $totpValid && ! $recoveryValid) {
        AuditLogger::log(
            'auth.2fa.failed',
            'Kode 2FA salah: '.$user->email,
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        return back()->withErrors([
            'code' => 'Kode verifikasi salah. Coba lagi atau gunakan kode pemulihan.',
        ]);
    }

    if ($recoveryValid) {
        $user->save();

        AuditLogger::log(
            'auth.2fa.recovery_used',
            'Login 2FA memakai kode pemulihan: '.$user->email,
            $user,
            ['email' => $user->email, 'remaining_codes' => count($remainingRecoveryCodes)],
            $request
        );
    }

    Auth::login($user);
    $request->session()->regenerate();
    $request->session()->forget(['2fa.user_id', '2fa.expires_at']);

    AuditLogger::log(
        'auth.login.success',
        'Login berhasil (2FA): '.$user->name.' ('.$user->role.').',
        $user,
        ['email' => $user->email, 'role' => $user->role, 'two_factor' => true],
        $request
    );

    return redirect()->intended($roleHome($user));
})->middleware('throttle:6,1')->name('two-factor.challenge.submit');

// ---------------------------------------------------------------------------
// Setup 2FA (semua role terautentikasi; admin diwajibkan middleware
// 'two-factor' yang mengarahkan ke halaman ini)
// ---------------------------------------------------------------------------

// Catatan: instance service TIDAK boleh di-capture ke closure route (use ($totp)) —
// route:cache menserialisasi capture, dan unserialize saat load cache bisa
// menghasilkan "incomplete object" → 500. Resolusi via app() di body closure.
Route::middleware('auth')->group(function (): void {
    Route::get('/two-factor/setup', function (Request $request) {
        /** @var TotpService $totp */
        $totp = app(TotpService::class);

        $user = $request->user();

        if ($user->hasTwoFactor()) {
            return view('auth.two-factor-setup', [
                'status' => 'enabled',
                'recoveryCount' => count($user->two_factor_recovery_codes ?? []),
            ]);
        }

        // Secret sementara di session sampai pengguna mengonfirmasi kode —
        // belum menyentuh data user.
        $secret = $request->session()->get('2fa.setup_secret');

        if (! filled($secret)) {
            $secret = $totp->generateSecret();
            $request->session()->put('2fa.setup_secret', $secret);
        }

        $uri = $totp->provisioningUri((string) config('app.name', 'SIRESTEDUH'), (string) $user->email, (string) $secret);

        return view('auth.two-factor-setup', [
            'status' => 'setup',
            'secret' => $secret,
            'qrDataUrl' => $totp->qrDataUrl($uri),
        ]);
    })->name('two-factor.setup');

    Route::post('/two-factor/setup', function (Request $request) {
        /** @var TotpService $totp */
        $totp = app(TotpService::class);

        $user = $request->user();

        if ($user->hasTwoFactor()) {
            return back()->withErrors(['code' => '2FA sudah aktif untuk akun ini.']);
        }

        $secret = $request->session()->get('2fa.setup_secret');

        if (! filled($secret)) {
            return back()->withErrors([
                'code' => 'Sesi pengaturan berakhir — muat ulang halaman ini dan pindai QR kembali.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $code = preg_replace('/\s+/', '', $validated['code']);

        if (! $totp->isValidCode((string) $secret, $code)) {
            return back()->withErrors([
                'code' => 'Kode salah. Periksa jam aplikasi authenticator Anda, lalu coba lagi.',
            ]);
        }

        // 8 kode pemulihan, disimpan sebagai hash bcrypt di dalam array
        // terenkripsi — cadangan saat ponsel hilang (anti lockout).
        $plainCodes = [];
        $hashedCodes = [];

        for ($i = 0; $i < 8; $i++) {
            $plainCodes[] = Str::upper(Str::random(4).'-'.Str::random(4));
            // Hash dinormalisasi (tanpa dash, kapital) agar toleran cara input.
            $hashedCodes[] = Hash::make(preg_replace('/[^A-Z0-9]/', '', $plainCodes[$i]));
        }

        $user->two_factor_secret = $secret;
        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = $hashedCodes;
        $user->save();

        $request->session()->forget('2fa.setup_secret');

        AuditLogger::log(
            'auth.2fa.enabled',
            '2FA diaktifkan: '.$user->email,
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        return redirect()->route('two-factor.setup')
            ->with('recoveryCodes', $plainCodes);
    })->name('two-factor.enable');

    Route::post('/two-factor/disable', function (Request $request) {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        AuditLogger::log(
            'auth.2fa.disabled',
            '2FA dinonaktifkan: '.$user->email,
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        return redirect()->route('two-factor.setup')->with('status', '2FA berhasil dinonaktifkan.');
    })->name('two-factor.disable');
});

Route::post('/logout', function (Request $request) {
    $user = $request->user();
    AuditLogger::log('auth.logout', 'Logout.', $user, ['email' => $user?->email], $request);

    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('logout');
