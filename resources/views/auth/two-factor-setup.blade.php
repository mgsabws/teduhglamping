@extends('layouts.auth')
@section('title', 'Keamanan Akun (2FA)')

@section('content')
    <div class="mb-6 flex items-center gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
            <svg class="h-5 w-5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </span>
        <div>
            <h1 class="font-display text-xl font-semibold text-emerald-950">
                {{ $status === 'enabled' ? '2FA Sudah Aktif' : 'Aktifkan Verifikasi 2 Langkah' }}
            </h1>
            <p class="text-[11px] text-stone-400">
                @if ($status === 'enabled')
                    Akun Anda terlindungi aplikasi authenticator
                @else
                    Lindungi akun dengan kode dari aplikasi authenticator (gratis, tanpa SMS/email)
                @endif
            </p>
        </div>
    </div>

    @if ($status === 'setup')
        <ol class="mb-5 space-y-2.5 text-xs leading-relaxed text-stone-600">
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">1</span>
                Pasang aplikasi authenticator: <strong>Google Authenticator</strong>, <strong>Aegis</strong>, atau <strong>FreeOTP</strong> (gratis).
            </li>
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">2</span>
                Pindai QR berikut (atau masukkan kunci manual):
            </li>
        </ol>

        {{-- QR — kartu putih menonjol agar mudah dipindai HP --}}
        <div class="mb-5 flex flex-col items-center gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <img src="{{ $qrDataUrl }}" alt="QR code authenticator — pindai dengan Google Authenticator"
                 class="h-52 w-52 rounded-xl border border-stone-200" width="208" height="208" />
            <div class="w-full">
                <p class="mb-1 text-[11px] font-semibold text-stone-500">Kunci manual (jika tidak bisa memindai):</p>
                <code id="totp-secret" class="block w-full truncate rounded-lg bg-stone-50 px-3 py-2 text-center font-mono text-xs font-bold text-stone-800 select-all">{{ $secret }}</code>
            </div>
        </div>

        <ol class="mb-5 space-y-2.5 text-xs leading-relaxed text-stone-600" start="3">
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

        <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-3.5">
            @csrf
            <input
                type="text"
                name="code"
                inputmode="numeric"
                autocomplete="one-time-code"
                pattern="[0-9]{6}"
                maxlength="6"
                required
                class="w-full rounded-xl border border-stone-300 bg-white py-2.5 text-center text-xl font-bold tracking-[0.4em] text-emerald-950 tabular-nums outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                placeholder="000000"
            />
            <button type="submit" class="w-full rounded-xl bg-emerald-800 px-4 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-900 active:scale-[0.98]">
                Aktifkan 2FA
            </button>
        </form>
    @else
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-center">
            <p class="text-xs font-semibold text-emerald-800">
                ✓ Verifikasi 2 Langkah aktif — setiap login meminta kode dari aplikasi authenticator Anda.
            </p>
        </div>

        {{-- Ganti perangkat / pasang ulang: QR baru untuk authenticator baru --}}
        <details class="mb-4 rounded-xl border border-stone-200 bg-white px-4 py-3">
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

        <p class="mb-2 text-center text-[11px] font-medium text-stone-500">
            Ponsel hilang? Admin lain dapat me-reset 2FA Anda lewat menu Pengguna.
        </p>
        <a
            href="{{ $roleHomePath }}"
            class="mb-4 block w-full rounded-xl bg-emerald-800 px-4 py-3 text-center text-sm font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-900 active:scale-[0.98]"
        >
            Masuk ke Dashboard
        </a>

        @if ($errors->has('password'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                {{ $errors->first('password') }}
            </div>
        @endif

        <details class="rounded-xl border border-stone-200 bg-white p-4">
            <summary class="cursor-pointer text-sm font-semibold text-rose-600">Nonaktifkan 2FA (perlu password)</summary>
            <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4 space-y-3">
                @csrf
                <input
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:ring-2 focus:ring-rose-400/20"
                    placeholder="Password akun Anda"
                />
                <button type="submit" class="w-full rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-rose-700 active:scale-[0.98]">
                    Nonaktifkan 2FA
                </button>
            </form>
        </details>
    @endif

    <div class="mt-5 text-center">
        <a href="{{ url()->previous() }}" class="text-xs font-medium text-stone-400 transition hover:text-stone-600">&larr; Kembali</a>
    </div>
@endsection