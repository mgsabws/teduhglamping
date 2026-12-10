@extends('layouts.auth')
@section('title', 'Masuk')

@section('content')
    <h1 class="font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Masuk</h1>
    <p class="mt-2 text-sm leading-relaxed text-stone-500">
        Lanjutkan ke dasbor Anda. Akun dibuat oleh admin &mdash; hubungi pengelola bila belum memiliki akses.
    </p>

    @if($errors->any())
        <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="text-sm text-rose-700">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold text-stone-600">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                   autocomplete="username" inputmode="email" autofocus
                   class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                   placeholder="nama@domain.com">
        </div>

        <div x-data="{ showPass: false }">
            <label for="password" class="mb-1.5 block text-xs font-bold text-stone-600">Kata sandi</label>
            <div class="relative">
                <input :type="showPass ? 'text' : 'password'" id="password" name="password" required
                       autocomplete="current-password"
                       class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 pr-11 text-sm text-stone-800 outline-none transition placeholder:text-stone-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                       placeholder="••••••••">
                <button type="button" @click="showPass = !showPass"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-stone-400 transition hover:text-stone-600"
                        :aria-label="showPass ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                    <svg x-show="!showPass" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showPass" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
        </div>

        <label class="flex items-center gap-2.5 text-sm text-stone-600">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                   class="h-4 w-4 rounded border-stone-300 text-emerald-700 focus:ring-emerald-500/30">
            Ingat saya <span class="text-xs text-stone-400">(akun tanpa 2FA)</span>
        </label>

        <button type="submit"
                class="w-full rounded-xl bg-emerald-800 px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-900 active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
            Masuk
        </button>
    </form>

    <p class="mt-10 text-center text-xs leading-relaxed text-stone-400">
        Lupa kata sandi? Hubungi admin &mdash; pemulihan akun dilakukan dari dasbor, bukan mandiri.
    </p>
@endsection