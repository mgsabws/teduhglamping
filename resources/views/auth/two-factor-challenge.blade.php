@extends('layouts.auth')
@section('title', 'Verifikasi 2 Langkah')

@section('content')
    <div class="mb-6 flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
            <svg class="h-6 w-6 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </span>
        <div>
            <h1 class="font-display text-2xl font-semibold text-emerald-950 sm:text-3xl">Verifikasi 2 Langkah</h1>
            <p class="text-xs text-stone-400">Satu langkah lagi menuju dasbor</p>
        </div>
    </div>

    <p class="text-sm leading-relaxed text-stone-500">
        Halo <span class="font-semibold text-stone-700">{{ $userName }}</span> &mdash; masukkan kode 6 digit dari
        aplikasi authenticator Anda (Google Authenticator / Aegis / FreeOTP).
    </p>

    @if($errors->has('code'))
        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
            {{ $errors->first('code') }}
        </div>
    @endif

    <form method="POST" action="{{ route('two-factor.challenge.submit') }}" class="mt-7 space-y-5">
        @csrf
        <div>
            <label for="code" class="mb-1.5 block text-xs font-bold text-stone-600">Kode verifikasi</label>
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
                class="w-full rounded-xl border border-stone-300 bg-white text-center text-2xl font-bold tracking-[0.5em] text-emerald-950 tabular-nums outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                placeholder="000000"
            />
            <p class="mt-2 text-xs leading-relaxed text-stone-400">
                Kehilangan ponsel? Hubungi admin &mdash; reset 2FA dilakukan dari menu Pengguna di dasbor.
            </p>
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-emerald-800 px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-900 active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2"
        >
            Verifikasi &amp; Masuk
        </button>
    </form>

    <div class="mt-7 text-center">
        <a href="{{ route('login') }}" class="text-xs font-medium text-stone-400 transition hover:text-stone-600">
            &larr; Kembali ke halaman login
        </a>
    </div>

    <p class="mt-4 text-center text-[11px] text-stone-400">
        Sesi verifikasi berlaku 5 menit. Kode TOTP berganti setiap 30 detik.
    </p>
@endsection