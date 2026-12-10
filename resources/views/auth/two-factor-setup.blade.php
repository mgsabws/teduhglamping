<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keamanan Akun (2FA) &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-50 via-white to-teal-50 px-4 py-10">
    <div class="mx-auto w-full max-w-lg">
        @if (session('status'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700" role="status">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-2xl bg-white p-8 shadow-xl border border-emerald-100">
            <div class="mb-6 text-center">
                <h1 class="font-display text-xl font-semibold text-gray-900">
                    {{ $status === 'enabled' ? '2FA Sudah Aktif' : 'Aktifkan Verifikasi 2 Langkah' }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($status === 'enabled')
                        Akun Anda dilindungi aplikasi authenticator — kode diminta ulang maks. sekali seminggu per perangkat.
                    @else
                        Lindungi akun dengan kode dari aplikasi authenticator (gratis, tanpa SMS/email).
                    @endif
                </p>
            </div>

            @if ($status === 'setup')
                <ol class="mb-6 space-y-3 text-sm text-gray-600">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">1</span>
                        Pasang aplikasi authenticator: <strong>Google Authenticator</strong>, <strong>Aegis</strong>, atau <strong>FreeOTP</strong> (gratis).
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">2</span>
                        Pindai QR berikut (atau masukkan kunci manual):
                    </li>
                </ol>

                <div class="mb-6 flex flex-col items-center gap-4">
                    <img src="{{ $qrDataUrl }}" alt="QR code authenticator" class="h-56 w-56 rounded-xl border border-gray-200 shadow-sm" />
                    <div class="w-full">
                        <p class="mb-1 text-xs font-semibold text-gray-500">Kunci manual (jika tidak bisa memindai):</p>
                        <code id="totp-secret" class="block w-full truncate rounded-lg bg-gray-50 px-3 py-2 text-center font-mono text-sm font-bold text-gray-800 select-all">{{ $secret }}</code>
                    </div>
                </div>

                <ol class="mb-6 space-y-3 text-sm text-gray-600" start="3">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">3</span>
                        Masukkan kode 6 digit yang muncul di aplikasi untuk mengaktifkan:
                    </li>
                </ol>

                @if ($errors->has('code'))
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                        {{ $errors->first('code') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4">
                    @csrf
                    <input
                        type="text"
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        required
                        class="w-full rounded-xl border-gray-300 text-center text-2xl font-bold tracking-[0.5em] tabular-nums focus:border-emerald-500 focus:ring-emerald-500"
                        placeholder="000000"
                    />
                    <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800">
                        Aktifkan 2FA
                    </button>
                </form>
            @else
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-center">
                    <p class="text-sm font-semibold text-emerald-800">
                        ✓ Verifikasi 2 Langkah aktif — setiap login meminta kode dari aplikasi authenticator Anda.
                    </p>
                </div>

                {{-- Ganti perangkat / pasang ulang: QR baru untuk authenticator baru --}}
                <details class="mb-4 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3">
                    <summary class="cursor-pointer text-xs font-bold text-stone-600 [&::-webkit-details-marker]:hidden">
                        Ganti perangkat / pasang ulang QR
                    </summary>
                    <p class="mt-2 text-xs leading-relaxed text-stone-500">
                        Pindah HP atau install ulang Google Authenticator? Buat QR baru — setelah kode
                        baru dikonfirmasi, akun authenticator yang lama tidak berlaku lagi.
                    </p>
                    <form method="POST" action="{{ route('two-factor.regenerate') }}"
                          onsubmit="return confirm('Buat QR 2FA baru? Authenticator lama tidak akan berlaku setelah kode baru dikonfirmasi.');">
                        @csrf
                        <button type="submit" class="mt-2 w-full rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-xs font-bold text-stone-700 transition hover:bg-stone-100 active:scale-[0.98]">
                            Buat QR baru
                        </button>
                    </form>
                </details>

                @php
                    $roleHomePath = match (auth()->user()->role) {
                        \App\Models\User::ROLE_ADMIN => '/admin',
                        \App\Models\User::ROLE_KASIR => '/pos',
                        \App\Models\User::ROLE_KASIR_MAKANAN => '/kasir-makanan',
                        \App\Models\User::ROLE_CHECKIN => '/checkin',
                        default => '/',
                    };
                @endphp

                <p class="mb-2 text-center text-xs font-medium text-gray-500">
                    Ponsel hilang? Admin lain dapat me-reset 2FA Anda lewat menu Pengguna.
                </p>
                <a
                    href="{{ $roleHomePath }}"
                    class="mb-4 block w-full rounded-xl bg-emerald-700 px-4 py-3 text-center text-sm font-bold text-white transition hover:bg-emerald-800"
                >
                    Masuk ke Dashboard →
                </a>

                @if ($errors->has('password'))
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                        {{ $errors->first('password') }}
                    </div>
                @endif

                <details class="rounded-xl border border-gray-200 p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-rose-600">Nonaktifkan 2FA (perlu password)</summary>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4 space-y-3">
                        @csrf
                        <input
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            required
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-rose-400 focus:ring-rose-400"
                            placeholder="Password akun Anda"
                        />
                        <button type="submit" class="w-full rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-rose-700">
                            Nonaktifkan 2FA
                        </button>
                    </form>
                </details>
            @endif

            <div class="mt-6 text-center">
                <a href="{{ url()->previous() }}" class="text-xs font-medium text-gray-400 transition hover:text-gray-600">&larr; Kembali</a>
            </div>
        </div>
    </div>
</body>
</html>