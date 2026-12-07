<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi 2 Langkah &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-50 via-white to-teal-50 flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-xl border border-emerald-100 p-8">
            <div class="text-center mb-6">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100">
                    <svg class="h-7 w-7 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h1 class="font-display text-xl font-semibold text-gray-900">Verifikasi 2 Langkah</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Halo <span class="font-semibold text-gray-700">{{ $userName }}</span>, masukkan kode 6 digit
                    dari aplikasi authenticator Anda (Google Authenticator / Aegis / FreeOTP).
                </p>
            </div>

            @if ($errors->has('code'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                    {{ $errors->first('code') }}
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.challenge.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="mb-1 block text-sm font-semibold text-gray-700">Kode verifikasi</label>
                    <input
                        type="text"
                        id="code"
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        required
                        autofocus
                        class="w-full rounded-xl border-gray-300 text-center text-2xl font-bold tracking-[0.5em] tabular-nums focus:border-emerald-500 focus:ring-emerald-500"
                        placeholder="000000"
                    />
                    <p class="mt-2 text-xs text-gray-400">
                        Kehilangan ponsel? Gunakan salah satu
                        <a href="#pemulihan" class="font-medium text-emerald-700 underline">kode pemulihan</a>
                        yang disimpan saat 2FA diaktifkan.
                    </p>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                >
                    Verifikasi &amp; Masuk
                </button>
            </form>

            <div class="mt-6 text-center">
                <a href="{{ route('login') }}" class="text-xs font-medium text-gray-400 transition hover:text-gray-600">
                    &larr; Kembali ke halaman login
                </a>
            </div>
        </div>

        <p class="mt-4 text-center text-xs text-gray-400">
            Sesi verifikasi berlaku 5 menit. Kode TOTP berganti setiap 30 detik.
        </p>
    </div>
</body>
</html>