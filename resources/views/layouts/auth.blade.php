<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Masuk') &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        /* Satu momen gerak koreografi saat muat — rise halus, hormati
           prefers-reduced-motion. Tanpa animasi berulang (kelas mewah). */
        @media (prefers-reduced-motion: no-preference) {
            .login-rise { animation: login-rise 640ms cubic-bezier(0.22, 1, 0.36, 1) both; }
            .login-rise-2 { animation: login-rise 640ms cubic-bezier(0.22, 1, 0.36, 1) 140ms both; }
        }
        @keyframes login-rise {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: none; }
        }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-[#FAFAF7] lg:flex">
    {{-- ================= PANEL MARKA (foto + pernyataan brand) ================= --}}
    <div class="relative flex min-h-[300px] flex-col justify-between overflow-hidden bg-emerald-950 px-6 py-8 text-white sm:min-h-[340px] lg:h-screen lg:w-[58%] lg:px-12 lg:py-12">
        {{-- Foto brand (self-hosted, sama dengan hero beranda) --}}
        <img src="{{ asset('images/hero-teduh.jpeg') }}" alt="" aria-hidden="true"
             class="absolute inset-0 h-full w-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/95 via-emerald-950/80 to-emerald-900/50"></div>
        {{-- Pendar teduh sudut kiri bawah --}}
        <div class="absolute -bottom-28 -left-24 h-96 w-96 rounded-full bg-lime-400/10 blur-3xl"></div>

        {{-- Wordmark --}}
        <div class="login-rise relative z-10 flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-lime-400/20 ring-1 ring-lime-300/40">
                <x-icon name="tent" class="w-5 h-5 text-lime-300" />
            </span>
            <span class="leading-tight">
                <span class="block text-base font-extrabold tracking-wide">SIRESTEDUH</span>
                <span class="block text-[10px] font-semibold text-lime-300/90">BUMDes Wisata Teduh</span>
            </span>
        </div>

        {{-- Pernyataan brand filosofis --}}
        <div class="login-rise-2 relative z-10 max-w-xl lg:py-8">
            <div class="mb-6 h-px w-14 bg-amber-200/70"></div>
            <p class="font-display text-2xl font-semibold leading-snug sm:text-3xl lg:text-4xl">
                Pergi untuk berikhtiar di dunia luar,<br>pulang untuk menenangkan jiwa.
            </p>
            <p class="mt-5 font-display text-sm italic text-emerald-100/75">
                Kaki Gunung Raung &middot; Sumberwringin, Bondowoso
            </p>
        </div>

        <div class="login-rise-2 relative z-10 text-[11px] text-emerald-100/55">
            &copy; {{ date('Y') }} BUMDes Wisata Teduh &mdash; Sistem Informasi Reservasi Terpadu
        </div>
    </div>

    {{-- ================= PANEL FORM (ivory, luas, tenang) ================= --}}
    <div class="flex flex-1 items-center justify-center px-5 py-12 sm:px-8 lg:h-screen lg:overflow-y-auto lg:py-14">
        <div class="login-rise-2 w-full max-w-md">
            @yield('content')
        </div>
    </div>
</body>
</html>