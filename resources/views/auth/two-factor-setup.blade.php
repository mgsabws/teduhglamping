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
        {{-- Kode pemulihan: ditampilkan SEKALI setelah 2FA diaktifkan --}}
        @if (session('recoveryCodes'))
            <div id="pemulihan" class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-6 shadow-sm">
                <h2 class="flex items-center gap-2 text-base font-extrabold text-amber-800">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Simpan Kode Pemulihan Sekarang
                </h2>
                <p class="mt-1 text-sm text-amber-700">
                    Kode ini hanya ditampilkan <strong>sekali</strong>. Setiap kode dapat dipakai menggantikan
                    kode authenticator bila ponsel Anda hilang. Simpan di tempat aman (password manager / catatan terenkripsi).
                </p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    @foreach (session('recoveryCodes') as $code)
                        <code class="rounded-lg bg-white px-3 py-2 text-center font-mono text-sm font-bold text-gray-800 shadow-sm">{{ $code }}</code>
                    @endforeach
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700" role="status">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-2xl bg-white p-8 shadow-xl border border-emerald-100">
            <div class="mb-6 text-center">
                <h1 class="text-xl font-extrabold text-gray-900">
                    {{ $status === 'enabled' ? '2FA Sudah Aktif' : 'Aktifkan Verifikasi 2 Langkah' }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($status === 'enabled')
                        Akun Anda dilindungi aplikasi authenticator + {{ $recoveryCount }} kode pemulihan tersisa.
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

                @php
                    $roleHomePath = match (auth()->user()->role) {
                        \App\Models\User::ROLE_ADMIN => '/admin',
                        \App\Models\User::ROLE_KASIR => '/pos',
                        \App\Models\User::ROLE_KASIR_MAKANAN => '/kasir-makanan',
                        \App\Models\User::ROLE_CHECKIN => '/checkin',
                        default => '/',
                    };
                @endphp

                <p class="mb-2 text-center text-xs font-medium text-amber-700">
                    ⚠ Pastikan 8 kode pemulihan di halaman ini sudah Anda simpan sebelum melanjutkan.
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