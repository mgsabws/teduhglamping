<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', 'CMS') — SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-800 antialiased">

@php
    // Tab CMS: sama untuk navbar desktop (atas) & bottom-nav mobile (bawah,
    // gaya Android seperti admin/staff) — satu sumber, dua presentasi.
    $cmsTabs = [
        ['label' => 'Dasbor', 'route' => 'cms.dashboard', 'pattern' => 'cms.dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['label' => 'Artikel', 'route' => 'cms.articles.index', 'pattern' => 'cms.articles.*', 'icon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z'],
        ['label' => 'Galeri', 'route' => 'cms.gallery.index', 'pattern' => 'cms.gallery.*', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['label' => 'Pengaturan', 'route' => 'cms.settings.edit', 'pattern' => 'cms.settings.*', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];
@endphp

{{-- Navbar desktop (md+): marka + tab garis bawah + akun --}}
<nav class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur" aria-label="Navigasi CMS">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
        <a href="{{ route('cms.dashboard') }}" class="flex shrink-0 items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-700 text-sm text-white">🌿</span>
            <span class="font-display text-base font-semibold text-stone-900">CMS Teduh</span>
        </a>

        <div class="hidden items-center gap-1 md:flex">
            @foreach($cmsTabs as $tab)
                @php
                    // Selalu bentuk blok: directive php satu-baris bisa tertelan
                    // regex penyimpanan blok Blade bila ada token serupa di komentar.
                    $tabActive = request()->routeIs($tab['pattern']);
                @endphp
                <a href="{{ route($tab['route']) }}"
                   @if($tabActive) aria-current="page" @endif
                   class="rounded-md px-3 py-1.5 text-sm font-semibold transition {{ $tabActive ? 'text-emerald-800 underline decoration-emerald-600 decoration-2 underline-offset-8' : 'text-stone-500 hover:text-stone-800' }}">{{ $tab['label'] }}</a>
            @endforeach
        </div>

        <div class="hidden items-center gap-3 md:flex">
            <span class="max-w-32 truncate text-xs font-semibold text-stone-500">{{ auth()->user()?->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-bold text-stone-600 transition hover:border-stone-400 hover:text-stone-800">Keluar</button>
            </form>
        </div>
    </div>
</nav>

{{-- Bottom-nav mobile (gaya Android seperti admin/staff): tab di BAWAH,
     bukan di atas — Keluar sebagai item terakhir --}}
<nav data-autohide-bar class="md:hidden fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white pb-safe shadow-[0_-4px_16px_rgba(0,0,0,0.06)]" aria-label="Menu CMS mobile">
    <div class="grid h-16 grid-cols-5">
        @foreach($cmsTabs as $tab)
            @php
                $tabActive = request()->routeIs($tab['pattern']);
            @endphp
            <a href="{{ route($tab['route']) }}"
               @if($tabActive) aria-current="page" @endif
               class="relative flex flex-col items-center justify-center gap-0.5 transition {{ $tabActive ? 'text-emerald-700' : 'text-stone-400' }}">
                @if($tabActive)<span class="absolute top-0 h-0.5 w-8 rounded-full bg-emerald-500"></span>@endif
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}"/>
                </svg>
                <span class="text-[9px] font-semibold">{{ $tab['label'] }}</span>
            </a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="contents">
            @csrf
            <button type="submit" class="flex flex-col items-center justify-center gap-0.5 text-stone-400 transition active:scale-95">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span class="text-[9px] font-semibold">Keluar</span>
            </button>
        </form>
    </div>
</nav>

<main class="mx-auto max-w-6xl px-4 py-6 pb-24 md:pb-6">
    @if(session('success'))
        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-700">{{ session('success') }}</p>
    @endif
    @yield('content')
</main>

</body>
</html>