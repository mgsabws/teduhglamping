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
        /* Satu momen gerak saat muat — rise halus, hormati prefers-reduced-
           motion. Tanpa animasi berulang (kelas mewah). */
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
<body class="relative min-h-screen bg-emerald-950 antialiased">
    {{-- Latar: dunia Teduh — foto cottage berkabut (self-hosted, srcset HP) --}}
    <img src="{{ asset('images/hero-teduh.jpeg') }}"
         srcset="{{ asset('images/hero-teduh-sm.jpeg') }} 1200w, {{ asset('images/hero-teduh.jpeg') }} 2000w"
         sizes="100vw"
         alt="" aria-hidden="true"
         class="fixed inset-0 h-full w-full object-cover object-center">
    <div class="fixed inset-0 bg-gradient-to-b from-emerald-950/90 via-emerald-950/80 to-emerald-900/85"></div>
    {{-- Pendar teduh lembut bawah --}}
    <div class="fixed -bottom-32 left-1/2 h-96 w-96 -translate-x-1/2 rounded-full bg-lime-400/10 blur-3xl"></div>

    <main class="relative z-10 flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            {{-- Wordmark marka --}}
            <div class="login-rise mb-5 flex items-center justify-center gap-2.5 text-white">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-lime-400/20 ring-1 ring-lime-300/40">
                    <x-icon name="tent" class="h-5 w-5 text-lime-300" />
                </span>
                <span class="text-sm font-extrabold tracking-wide">SIRESTEDUH</span>
            </div>

            {{-- Kartu ivory kompak --}}
            <div class="login-rise-2 rounded-2xl bg-[#FAFAF7] p-6 shadow-2xl shadow-emerald-950/60 sm:p-7">
                @yield('content')
            </div>

            <p class="login-rise-2 mt-5 text-center text-[11px] leading-relaxed text-emerald-100/60">
                &copy; {{ date('Y') }} BUMDes Wisata Teduh &mdash; Kaki Gunung Raung, Sumberwringin
            </p>
        </div>
    </main>
</body>
</html>