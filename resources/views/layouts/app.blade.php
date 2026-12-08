<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#15803d">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'SIRESTEDUH') &mdash; BUMDes Wisata Teduh</title>
    {{-- Fraunces (display heading) — Google Fonts; body tetap Inter self-host --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('head')
</head>
<body class="bg-gray-50 text-gray-800 antialiased" data-layout="public" x-data="{ open: false, scrolled: false }">

{{-- Staff mode (POS kasir & kasir makanan): shell aplikasi TANPA navbar tamu,
     bottom nav tamu, chatbot, dan footer — halaman staf punya header/nav-nya
     sendiri dan butuh layar penuh. Halaman publik/persiapan tidak terpengaruh. --}}
@php
    $staffMode = request()->routeIs('pos.officer.*', 'kasir.makanan.*');
@endphp

@unless($staffMode)
{{-- Navbar publik — sticky, animasi halus, responsif HP/tablet/laptop --}}
@php
    $navLink = fn (string $label, string $href, string $prefix) => (object) [
        'label' => $label, 'href' => $href, 'active' => request()->is($prefix),
    ];
    $navItems = [
        $navLink('Beranda', url('/'), '/'),
        $navLink('Reservasi', url('/checkout'), 'checkout'),
        $navLink('Status Pesanan', url('/status'), 'status'),
    ];
@endphp
<nav @scroll.window="scrolled = window.scrollY > 10"
     @keydown.escape.window="open = false"
     class="sticky top-0 z-40 text-white transition-all duration-300"
     :class="scrolled ? 'shadow-xl shadow-green-950/30' : 'shadow-md'">

    {{-- Garis aksen gradasi bergerak --}}
    <div class="navbar-shimmer h-0.75 bg-linear-to-r from-lime-400 via-emerald-300 to-teal-400 from-20% via-50% to-80%"></div>

    <div class="transition-all duration-300"
         :class="scrolled ? 'bg-green-900/85 backdrop-blur-md' : 'bg-green-800'">

        <div class="max-w-7xl mx-auto px-3 sm:px-4 flex items-center justify-between gap-3 h-14 sm:h-16">

            {{-- Logo --}}
            <a href="{{ url('/') }}" class="nav-logo group flex items-center gap-2.5 shrink-0 focus-visible:ring-2 focus-visible:ring-lime-300 rounded-xl">
                <span class="nav-logo-icon w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-lime-400/20 ring-1 ring-lime-300/40 flex items-center justify-center transition-transform duration-300 group-hover:scale-110 group-active:scale-95"><x-icon name="tent" class="w-5 h-5 sm:w-6 sm:h-6 text-lime-300" /></span>
                <span class="leading-tight">
                    <span class="block text-base sm:text-lg font-extrabold tracking-wide">SIRESTEDUH</span>
                    <span class="hidden sm:block text-[10px] text-lime-300/90 font-semibold">BUMDes Wisata Teduh</span>
                </span>
            </a>

            {{-- Menu desktop & tablet (>= md) --}}
            <div class="hidden md:flex items-center gap-1 lg:gap-2">
                @foreach ($navItems as $item)
                    <a href="{{ $item->href }}"
                       class="relative group px-3 py-2 text-sm lg:text-[15px] font-semibold rounded-lg transition-all duration-300 active:scale-95 focus-visible:ring-2 focus-visible:ring-lime-300 focus-visible:outline-none {{ $item->active ? 'text-lime-300' : 'text-green-50 hover:text-white' }}">
                        {{ $item->label }}
                        <span class="absolute left-3 right-3 -bottom-0.5 h-0.5 rounded-full bg-lime-300 origin-left transition-transform duration-300 {{ $item->active ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                    </a>
                @endforeach
                
                {{-- CTA Button --}}
                <a href="{{ url('/checkout') }}"
                   class="ml-2 inline-flex items-center gap-2 rounded-xl bg-lime-400 px-4 py-2 text-sm font-bold text-green-950 shadow-lg shadow-lime-500/30 transition-all duration-300 hover:bg-lime-300 hover:shadow-xl hover:shadow-lime-400/40 active:translate-y-0">
                    <x-icon name="ticket" class="w-4 h-4" /> Reservasi
                </a>
            </div>

           
        </div>

       
    </div>
</nav>
@endunless

{{-- Flash Messages --}}
@if(session('success'))
    <div class="max-w-7xl mx-auto mt-4 px-4">
        <div class="bg-green-100 border border-green-400 text-green-800 rounded px-4 py-3">
            {{ session('success') }}
        </div>
    </div>
@endif
@if(session('error'))
    <div class="max-w-7xl mx-auto mt-4 px-4">
        <div class="bg-red-100 border border-red-400 text-red-800 rounded px-4 py-3">
            {{ session('error') }}
        </div>
    </div>
@endif

<main class="{{ $staffMode ? 'w-full' : 'max-w-7xl mx-auto px-4 py-8 pb-24 md:pb-8' }}">
    @yield('content')
</main>

@unless($staffMode)
{{-- Bottom nav (HP & tablet) — gaya Android bottom navigation --}}
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-green-900/95 backdrop-blur-md border-t border-white/10 shadow-2xl pb-safe">
    <div class="grid grid-cols-3 h-16">
        @php
            $bnItems = [
                ['label'=>'Beranda','href'=>url('/'),'icon'=>'home','active'=>request()->is('/')],
                ['label'=>'Reservasi','href'=>url('/checkout'),'icon'=>'ticket','active'=>request()->is('checkout*')],
                ['label'=>'Status','href'=>url('/status'),'icon'=>'clipboard','active'=>request()->is('status*')],
            ];
        @endphp
        @foreach ($bnItems as $it)
            <a href="{{ $it['href'] }}"
               class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-semibold transition-all duration-200 active:scale-90 {{ $it['active'] ? 'text-lime-300' : 'text-green-100 hover:text-white' }}">
                <x-icon name="{{ $it['icon'] }}" class="w-6 h-6" />
                <span>{{ $it['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
@endunless

@unless($staffMode)
{{-- Footer — Complete with links, contact, and social media --}}
<footer class="bg-green-900 text-green-200 mt-12 relative overflow-hidden pb-24 md:pb-0">
    <div class="navbar-shimmer h-0.75 bg-linear-to-r from-lime-400 via-emerald-300 to-teal-400 opacity-70"></div>

    <div class="max-w-7xl mx-auto px-4 py-12">
        <div class="grid gap-8 md:grid-cols-4">
            {{-- Brand --}}
            <div class="md:col-span-2">
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-lime-400/20 ring-1 ring-lime-300/40">
                        <x-icon name="tent" class="w-7 h-7 text-lime-300" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-white">SIRESTEDUH</h3>
                        <p class="text-sm text-green-300">BUMDes Wisata Teduh</p>
                    </div>
                </div>
                <p class="mb-4 text-sm leading-relaxed text-green-300/80">
                    Sistem reservasi online untuk glamping, aula, alat wisata, dan tiket masuk. 
                    Pesan mudah, bayar aman, e-ticket instan.
                </p>
                <div class="flex gap-3">
                    <a href="#" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-green-200 transition hover:bg-white/20 hover:text-white" aria-label="Instagram">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.012 3.252 0 4.771 1.699 4.872 4.75.096 1.265.012 4.85.012 4.85 0 3.252-1.699 4.771-4.75 4.872-1.265.096-4.85.012-4.85.012-3.252 0-4.771-1.699-4.872-4.75-.096-1.265-.012-4.85-.012-4.85 0-3.252 1.699-4.771 4.75-4.872 1.265-.096 4.85-.012 4.85-.012zM12 0c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948s.014 3.667.072 4.947c.2 4.358 2.618 6.78 6.98 6.98 1.281.059 1.689.073 4.948.073s3.667-.014 4.947-.072c4.358-.2 6.78-2.618 6.98-6.98.059-1.281.073-1.689.073-4.948s-.014-3.667-.072-4.947c-.2-4.358-2.618-6.78-6.98-6.98C15.667.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
                        </svg>
                    </a>
                    <a href="#" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-green-200 transition hover:bg-white/20 hover:text-white" aria-label="Facebook">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.128 11.854v-8.385H7.078v-3.47h3.05V9.356c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </a>
                    <a href="#" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-green-200 transition hover:bg-white/20 hover:text-white" aria-label="TikTok">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/>
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="mb-4 text-sm font-bold text-white">Menu</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ url('/') }}" class="text-green-300 transition hover:text-white">Beranda</a></li>
                    <li><a href="{{ url('/checkout') }}" class="text-green-300 transition hover:text-white">Reservasi</a></li>
                    <li><a href="{{ url('/status') }}" class="text-green-300 transition hover:text-white">Cek Status</a></li>
                    <li><a href="{{ url('/checkout?tab=tiket') }}" class="text-green-300 transition hover:text-white">Tiket Masuk</a></li>
                </ul>
            </div>

            {{-- Contact --}}
            <div>
                <h4 class="mb-4 text-sm font-bold text-white">Kontak</h4>
                <ul class="space-y-3 text-sm text-green-300">
                    <li class="flex items-start gap-2">
                        <x-icon name="map-pin" class="w-4 h-4 mt-0.5 shrink-0 text-lime-300" />
                        <span>Dusun Linggusari, Desa Rejo Agung, Kec. Sumberwringin, Kab. Bondowoso, Jawa Timur</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="phone" class="w-4 h-4 shrink-0 text-lime-300" />
                        <span>{{ config('services.payment.whatsapp') }}</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="clock" class="w-4 h-4 shrink-0 text-lime-300" />
                        <span>{{ $openingHours['weekday'] }} WIB</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Bottom Bar --}}
        <div class="mt-8 border-t border-white/10 pt-8">
            <div class="flex flex-col items-center justify-between gap-4 sm:flex-row">
                <p class="text-sm text-green-300/70">
                    &copy; {{ date('Y') }} Teduh Glamping &mdash; SIRESTEDUH. All rights reserved.
                </p>
                <div class="flex gap-6 text-sm">
                    <a href="#" class="text-green-300 transition hover:text-white">Privacy Policy</a>
                    <a href="#" class="text-green-300 transition hover:text-white">Terms of Service</a>
                    @guest
                        <a href="{{ route('login') }}" class="text-lime-300 font-semibold transition hover:text-lime-200">
                            Masuk
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </div>
</footer>
@endunless

@unless($staffMode)
@include('components.chatbot')
@endunless

<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
</script>
</body>
</html>
