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
    {{-- SEO per halaman: controller mengisi $seo (deskripsi, OG, JSON-LD);
         tanpa $seo memakai deskripsi default situs --}}
    <meta name="description" content="{{ $seo['description'] ?? 'Wisata alam & glamping BUMDes Wisata Teduh di kaki Gunung Raung — tenda, aula, alat wisata, dan tiket masuk. Pesan online, e-ticket QR, kopi arabika petani lokal.' }}">
    @isset($seo)
        <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:locale" content="id_ID">
        <meta property="og:title" content="{{ $seo['title'] ?? '' }}">
        @if(!empty($seo['description']))<meta property="og:description" content="{{ $seo['description'] }}">@endif
        @if(!empty($seo['image']))<meta property="og:image" content="{{ $seo['image'] }}">@endif
        @if(!empty($seo['url']))<meta property="og:url" content="{{ $seo['url'] }}">@endif
        @if(!empty($seo['jsonld']))<script type="application/ld+json">{!! $seo['jsonld'] !!}</script>@endif
    @endisset
    {{-- Font self-host via @fontsource (app.css) — Roboto body + Fraunces display --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('head')
</head>
<body class="bg-gray-50 text-gray-800 antialiased" data-layout="public" x-data="{ open: false, scrolled: false }">

{{-- Staff mode (POS kasir, kasir makanan & persiapan): shell aplikasi TANPA
     chrome tamu (navbar/bottom-nav/chatbot/footer publik) — diganti NAVBAR +
     FOOTER STAFF bersama yang menghubungkan semua halaman staf per role. --}}
@php
    $staffMode = request()->routeIs('pos.officer.*', 'kasir.makanan.*', 'persiapan.*', 'kasir.pengeluaran.*', 'kasir.verifikasi.*');
@endphp

@if($staffMode)
@php
    $staffRole = auth()->user()?->role;
    $staffRoleLabel = match ($staffRole) {
        \App\Models\User::ROLE_KASIR_MAKANAN => 'Kasir Makanan',
        default => 'Kasir',
    };
    // Persiapan = wilayah kasir (check-in fokus scanner/pesanan/antrean via
    // bottom-nav mereka sendiri — tidak memakai shell staf ini).
    $staffTabs = match ($staffRole) {
        \App\Models\User::ROLE_KASIR_MAKANAN => [
            ['label' => 'Kasir', 'route' => 'kasir.makanan.index', 'pattern' => 'kasir.makanan.index'],
            ['label' => 'Persiapan', 'route' => 'persiapan.index', 'pattern' => 'persiapan.*'],
            ['label' => 'Pengeluaran', 'route' => 'kasir.pengeluaran.index', 'pattern' => 'kasir.pengeluaran.*'],
            ['label' => 'Riwayat', 'route' => 'kasir.makanan.riwayat', 'pattern' => 'kasir.makanan.riwayat'],
        ],
        default => [
            ['label' => 'POS', 'route' => 'pos.officer.index', 'pattern' => 'pos.officer.index'],
            ['label' => 'Persiapan', 'route' => 'persiapan.index', 'pattern' => 'persiapan.*'],
            ['label' => 'Verifikasi', 'route' => 'kasir.verifikasi.index', 'pattern' => 'kasir.verifikasi.*'],
            ['label' => 'Pengeluaran', 'route' => 'kasir.pengeluaran.index', 'pattern' => 'kasir.pengeluaran.*'],
            ['label' => 'Riwayat', 'route' => 'pos.officer.riwayat', 'pattern' => 'pos.officer.riwayat'],
        ],
    };
@endphp
{{-- Navbar staff (statis, tanpa konflik z-index dengan sticky header halaman) --}}
<nav class="bg-green-900 text-green-100 shadow-md" aria-label="Navigasi staff">
    <div class="mx-auto flex min-h-12 max-w-7xl items-center justify-between gap-2 px-3 py-1.5 sm:gap-3 sm:px-4">
        <div class="flex min-w-0 items-center gap-2 sm:gap-3">
            <span class="shrink-0 text-sm font-extrabold text-white">SIRESTEDUH</span>
            <span class="hidden shrink-0 text-[10px] font-semibold text-green-300 sm:inline">Staff · {{ $staffRoleLabel }}</span>
            <div class="flex items-center gap-1 overflow-x-auto">
                @foreach($staffTabs as $tab)
                    @php
                        // Selalu bentuk blok: directive php satu-baris bisa
                        // tertelan regex penyimpanan blok Blade bila ada
                        // penanda @end di file yang sama.
                        $tabActive = request()->routeIs($tab['pattern']);
                    @endphp
                    <a href="{{ route($tab['route']) }}"
                       class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition {{ $tabActive ? 'bg-lime-400 text-green-950' : 'text-green-100 hover:bg-green-800' }}">{{ $tab['label'] }}</a>
                @endforeach
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <span class="hidden max-w-32 truncate text-[11px] font-semibold text-green-200 md:inline">{{ auth()->user()?->name }}</span>

            {{-- Bel notifikasi in-app (verifikasi menunggu + kedatangan hari ini) --}}
            <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                <button type="button" @click="notifOpen = !notifOpen"
                        class="relative flex h-8 w-8 items-center justify-center rounded-lg text-base transition hover:bg-green-800"
                        aria-label="Notifikasi">
                    🔔
                    <span id="notif-badge" class="absolute -right-0.5 -top-0.5 min-w-[16px] rounded-full bg-rose-500 px-1 text-center text-[9px] font-extrabold leading-4 text-white ring-2 ring-green-900 {{ ($staffNotifSummary['total'] ?? 0) === 0 ? 'hidden' : '' }}">{{ $staffNotifSummary['total'] ?? 0 }}</span>
                </button>
                <div x-show="notifOpen" x-cloak x-transition.opacity
                     class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-1.5rem)] rounded-xl border border-gray-200 bg-white p-2 shadow-xl">
                    <p class="px-2 pb-1.5 text-[10px] font-bold uppercase tracking-wide text-gray-500">Notifikasi — persiapan & verifikasi</p>
                    <div id="notif-items" class="max-h-72 space-y-1 overflow-y-auto overscroll-contain">
                        <p class="px-2 py-3 text-center text-[11px] text-gray-400">Memuat…</p>
                    </div>
                    <p id="notif-updated" class="px-2 pt-1.5 text-[9px] text-gray-400"></p>
                </div>
            </div>

            <a href="{{ route('two-factor.setup') }}" title="Keamanan 2FA — QR authenticator"
               class="rounded-lg border border-green-700 px-2 py-1 text-[10px] font-bold text-green-200 transition hover:bg-green-800">2FA</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-green-700 px-2 py-1 text-[10px] font-bold text-green-200 transition hover:bg-green-800">Keluar</button>
            </form>
        </div>
    </div>
</nav>
<script>
    (function () {
        const badge = document.getElementById('notif-badge');
        const itemsEl = document.getElementById('notif-items');
        const updatedEl = document.getElementById('notif-updated');
        const url = @json(route('staff.notifications.index'));

        const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        async function poll() {
            try {
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) {
                    return;
                }

                const data = await res.json();
                const total = (data.pending_verifications || 0) + (data.today_checkins || 0);

                badge.textContent = total;
                badge.classList.toggle('hidden', total === 0);

                if (data.items.length === 0) {
                    itemsEl.innerHTML = '<p class="px-2 py-3 text-center text-[11px] text-gray-400">Tidak ada notifikasi — semua terkendali. 🎉</p>';
                } else {
                    itemsEl.innerHTML = data.items.map((item) => {
                        const clickable = item.type !== 'verification' || data.can_verify;
                        const icon = item.type === 'verification' ? '💳' : '🧳';
                        const text = esc((item.type === 'verification' ? 'Verifikasi: ' : 'Kedatangan: ') + item.label);
                        const href = clickable ? esc(item.link) : '';

                        return clickable
                            ? `<a href="${href}" class="block rounded-lg bg-gray-50 px-2 py-1.5 text-[11px] font-semibold text-gray-700 transition hover:bg-emerald-50">${icon} ${text}</a>`
                            : `<p class="rounded-lg bg-gray-50 px-2 py-1.5 text-[11px] font-semibold text-gray-500">${icon} ${text}</p>`;
                    }).join('');
                }

                updatedEl.textContent = 'Diperbarui ' + esc(data.generated_at) + ' WIB · poll 20 dtk';
            } catch (error) {
                // gagal poll → badge/panel tetap dengan nilai terakhir
            }
        }

        poll();
        setInterval(poll, 20000);

        // Hilangkan notif SEGERA saat kasir kembali ke tab (verifikasi bisa
        // terjadi di tab lain / perangkat lain) — tanpa menunggu interval.
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                poll();
            }
        });
        window.addEventListener('focus', poll);
    })();
</script>
@endif

@unless($staffMode)
{{-- Navbar publik — sticky, animasi halus, responsif HP/tablet/laptop --}}
@php
    $navLink = fn (string $label, string $href, string $prefix) => (object) [
        'label' => $label, 'href' => $href, 'active' => request()->is($prefix),
    ];
    $navItems = [
        $navLink('Beranda', url('/'), '/'),
        $navLink('Artikel', url('/artikel'), 'artikel'),
        $navLink('Galeri', url('/galeri'), 'galeri'),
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
                       @if($item->active) aria-current="page" @endif
                       class="relative group px-3 py-2 text-sm lg:text-[15px] font-semibold rounded-lg transition-all duration-300 active:scale-95 focus-visible:ring-2 focus-visible:ring-lime-300 focus-visible:outline-none {{ $item->active ? 'text-lime-300' : 'text-green-50 hover:text-white' }}">
                        {{ $item->label }}
                        <span class="absolute left-3 right-3 -bottom-0.5 h-0.5 rounded-full bg-lime-300 origin-left transition-transform duration-300 {{ $item->active ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100' }}"></span>
                    </a>
                @endforeach

                {{-- User role yang login: pintasan kembali ke halaman kerja --}}
                @if(auth()->check())
                    <a href="{{ auth()->user()->dashboardUrl() }}"
                       class="ml-2 inline-flex items-center gap-1.5 rounded-xl border border-green-400/40 px-3 py-2 text-sm font-bold text-green-100 transition-all duration-300 hover:border-lime-300 hover:text-white active:translate-y-0">
                        <x-icon name="home" class="w-4 h-4" /> Dasbor Saya
                    </a>
                    {{-- Keamanan 2FA: halaman QR authenticator (semua role) --}}
                    <a href="{{ route('two-factor.setup') }}" title="Keamanan 2FA — QR authenticator"
                       class="ml-1 hidden items-center gap-1 rounded-xl border border-green-400/40 px-2.5 py-2 text-sm font-bold text-green-100 transition-all duration-300 hover:border-lime-300 hover:text-white active:translate-y-0 sm:inline-flex">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        2FA
                    </a>
                @endif

                {{-- CTA tombol reservasi (satu pintu masuk pemesanan) --}}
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

@if($staffMode)
{{-- Footer staff bersama (pb extra di mobile: bar keranjang POS fixed di atasnya) --}}
<footer class="border-t border-gray-200 bg-white px-4 py-4 pb-20 text-center md:pb-4">
    <p class="text-[11px] font-bold text-gray-600">SIRESTEDUH · Workspace {{ $staffRoleLabel }}</p>
    <p class="mt-0.5 text-[10px] text-gray-400">BUMDes Wisata Teduh · Sumberwringin, Bondowoso — halaman internal staf</p>
</footer>
@endif

@unless($staffMode)
{{-- Bottom nav (HP & tablet) — gaya Android bottom navigation --}}
<nav data-autohide-bar class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-green-900/95 backdrop-blur-md border-t border-white/10 shadow-2xl pb-safe">
    @php
        $bnItems = [
            ['label'=>'Beranda','href'=>url('/'),'icon'=>'home','active'=>request()->is('/')],
            ['label'=>'Reservasi','href'=>url('/checkout'),'icon'=>'ticket','active'=>request()->is('checkout*')],
        ];

        // Guest: 'Cek Status' masuk bottom-nav (footer publik disembunyikan
        // di mobile); user login: Diganti pintasan Dasbor (5 kolom dua-duanya).
        if (! auth()->check()) {
            $bnItems[] = ['label'=>'Status','href'=>url('/status'),'icon'=>'clipboard','active'=>request()->is('status*')];
        }

        $bnItems[] = ['label'=>'Artikel','href'=>url('/artikel'),'icon'=>'document','active'=>request()->is('artikel*')];
        $bnItems[] = ['label'=>'Galeri','href'=>url('/galeri'),'icon'=>'photo','active'=>request()->is('galeri*')];

        if (auth()->check()) {
            $bnItems[] = ['label'=>'Dasbor','href'=>auth()->user()->dashboardUrl(),'icon'=>'building','active'=>false];
        }
    @endphp
    <div class="grid h-16 {{ count($bnItems) === 5 ? 'grid-cols-5' : 'grid-cols-4' }}">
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
<footer class="hidden bg-green-900 text-green-200 mt-12 relative overflow-hidden md:block">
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
                {{-- Kanal sosial resmi: WhatsApp + IG/TikTok dari CMS → Pengaturan --}}
                <div class="flex flex-wrap items-center gap-2">
                    <a href="https://wa.me/{{ '62' . ltrim(preg_replace('/\D/', '', (string) config('services.payment.whatsapp')), '0') }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 rounded-full bg-lime-400/20 px-4 py-2 text-sm font-bold text-lime-200 ring-1 ring-lime-300/40 transition hover:bg-lime-400/30 hover:text-white">
                        <x-icon name="phone" class="w-4 h-4" />
                        Chat WhatsApp
                    </a>
                    @if($socialLinks['instagram'] ?? null)
                        <a href="{{ $socialLinks['instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram Teduh"
                           class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-green-200 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                        </a>
                    @endif
                    @if($socialLinks['tiktok'] ?? null)
                        <a href="{{ $socialLinks['tiktok'] }}" target="_blank" rel="noopener" aria-label="TikTok Teduh"
                           class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-green-200 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                        </a>
                    @endif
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
                    <li><a href="{{ url('/artikel') }}" class="text-green-300 transition hover:text-white">Artikel</a></li>
                    <li><a href="{{ url('/galeri') }}" class="text-green-300 transition hover:text-white">Galeri</a></li>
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
                        <a href="https://wa.me/{{ '62' . ltrim(preg_replace('/\D/', '', (string) config('services.payment.whatsapp')), '0') }}" target="_blank" rel="noopener"
                           class="text-green-300 transition hover:text-white">{{ config('services.payment.whatsapp') }}</a>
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
{{-- Dock mobile (footer publik disembunyikan di HP): Masuk + WhatsApp
     melayang di atas bottom-nav; gelembung chatbot sudah melayang sendiri --}}
<div data-autohide-bar class="md:hidden fixed right-4 bottom-36 z-40 flex flex-col items-end gap-2 print:hidden">
    @unless(auth()->check())
        <a href="{{ route('login') }}"
           class="rounded-full bg-green-900/90 px-3.5 py-2 text-[11px] font-bold text-white shadow-lg ring-1 ring-white/10 backdrop-blur transition active:scale-95">
            Masuk
        </a>
    @endunless
    <a href="https://wa.me/{{ '62' . ltrim(preg_replace('/\D/', '', (string) config('services.payment.whatsapp')), '0') }}"
       target="_blank" rel="noopener" aria-label="Chat WhatsApp"
       class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-600 text-white shadow-lg ring-1 ring-white/20 transition active:scale-95">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
    </a>
</div>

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
