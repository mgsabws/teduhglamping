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
$roleHome = fn (User $user): string => $user->dashboardUrl();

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

        // Cookie kepercayaan perangkat: perangkat yang sudah pernah menyelesaikan
        // verifikasi 2FA hanya dimintai kode sekali dalam 7 hari (kebijakan
        // "2FA seminggu sekali"). Nilai = {userId}|{timestamp aktivasi 2FA};
        // dienkripsi EncryptCookies (anti-pemalsuan) dan otomatis batal bila
        // 2FA dinonaktifkan/diaktifkan ulang (timestamp berubah).
        $trustCookie = (string) $request->cookies->get('2fa_trust', '');
        $expectedTrust = $user->id.'|'.$user->two_factor_confirmed_at?->getTimestamp();
        $isTrustedDevice = filled($trustCookie)
            && $expectedTrust !== null
            && hash_equals($expectedTrust, $trustCookie);

        // 2FA aktif (dan perangkat belum dipercaya): jangan selesaikan login di
        // sini — arahkan ke tantangan kode. User belum terautentikasi penuh
        // sampai kode TOTP valid.
        if ($requiresTwoFactor && ! $isTrustedDevice) {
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
            ['email' => $user->email, 'role' => $user->role, 'two_factor' => $requiresTwoFactor, 'trusted_device' => $isTrustedDevice],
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

    $totpValid = filled($user->two_factor_secret)
        && $totp->isValidCode((string) $user->two_factor_secret, $code);

    if (! $totpValid) {
        AuditLogger::log(
            'auth.2fa.failed',
            'Kode 2FA salah: '.$user->email,
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        return back()->withErrors([
            'code' => 'Kode verifikasi salah. Coba lagi.',
        ]);
    }

    Auth::login($user);
    $request->session()->regenerate();
    $request->session()->forget(['2fa.user_id', '2fa.expires_at']);

    // Cookie kepercayaan perangkat (7 hari): browser ini tidak lagi dimintai
    // kode selama periode tersebut ("2FA seminggu sekali"). Nilai terikat user +
    // timestamp aktivasi 2FA, dienkripsi EncryptCookies (anti-pemalsuan).
    cookie()->queue('2fa_trust', $user->id.'|'.$user->two_factor_confirmed_at?->getTimestamp(), 60 * 24 * 7);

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
Route::middleware('auth')->group(function () use ($roleHome): void {
    Route::get('/two-factor/setup', function (Request $request) {
        /** @var TotpService $totp */
        $totp = app(TotpService::class);

        $user = $request->user();

        // Flag regen: user ter-autentikasi sedang pasang ulang (ganti perangkat)
        // — secret baru di session, QR ditampilkan meski 2FA lama aktif.
        $regenerating = $request->session()->has('2fa.regen');

        if ($user->hasTwoFactor() && ! $regenerating) {
            return view('auth.two-factor-setup', [
                'status' => 'enabled',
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

    // Pasang ulang 2FA (ganti perangkat): secret baru di session + flag regen,
    // lalu halaman setup menampilkan QR baru. Konfirmasi via POST setup yang
    // sama (overwrite secret lama setelah kode baru valid).
    Route::post('/two-factor/regenerate', function (Request $request) {
        /** @var TotpService $totp */
        $totp = app(TotpService::class);

        $user = $request->user();

        $request->session()->put('2fa.setup_secret', $totp->generateSecret());
        $request->session()->put('2fa.regen', true);

        AuditLogger::log(
            'auth.2fa.regen_started',
            'Mulai pasang ulang 2FA (ganti perangkat): '.$user->email,
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        return redirect()->route('two-factor.setup');
    })->name('two-factor.regenerate');

    Route::post('/two-factor/setup', function (Request $request) use ($roleHome) {
        /** @var TotpService $totp */
        $totp = app(TotpService::class);

        $user = $request->user();

        $regenerating = $request->session()->has('2fa.regen');

        if ($user->hasTwoFactor() && ! $regenerating) {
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

        $user->two_factor_secret = $secret;
        $user->two_factor_confirmed_at = now();
        $user->save();

        $request->session()->forget(['2fa.setup_secret', '2fa.regen']);

        AuditLogger::log(
            $regenerating ? 'auth.2fa.reenrolled' : 'auth.2fa.enabled',
            ($regenerating ? '2FA dipasang ulang (ganti perangkat): ' : '2FA diaktifkan: ').$user->email,
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $request
        );

        // Setup selesai → langsung ke dashboard role terkait (kode pemulihan
        // dihapus atas permintaan owner). Ponsel hilang: admin lain dapat memakai
        // tombol "Reset 2FA" di menu Pengguna.
        return redirect()->to($roleHome($user))->with(
            'status',
            $regenerating
                ? '2FA diperbarui — mulai sekarang gunakan kode dari aplikasi authenticator baru Anda.'
                : '2FA berhasil diaktifkan.'
        );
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
