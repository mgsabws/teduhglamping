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

{{-- Navbar CMS: marka brand + tab garis bawah (aktif jelas, hemat warna) --}}
<nav class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur" aria-label="Navigasi CMS">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
        <div class="flex items-center gap-4 sm:gap-6">
            <a href="{{ route('cms.dashboard') }}" class="flex items-center gap-2 shrink-0">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-700 text-sm text-white">🌿</span>
                <span class="font-display text-base font-semibold text-stone-900">CMS Teduh</span>
            </a>
            @php
                $cmsTabs = [
                    ['label' => 'Dasbor', 'route' => 'cms.dashboard', 'pattern' => 'cms.dashboard'],
                    ['label' => 'Artikel', 'route' => 'cms.articles.index', 'pattern' => 'cms.articles.*'],
                    ['label' => 'Galeri', 'route' => 'cms.gallery.index', 'pattern' => 'cms.gallery.*'],
                ];
            @endphp
            <div class="flex items-center gap-1">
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
        </div>
        <div class="flex items-center gap-3">
            <span class="hidden max-w-32 truncate text-xs font-semibold text-stone-500 sm:inline">{{ auth()->user()?->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-bold text-stone-600 transition hover:border-stone-400 hover:text-stone-800">Keluar</button>
            </form>
        </div>
    </div>
</nav>

<main class="mx-auto max-w-6xl px-4 py-6">
    @if(session('success'))
        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-700">{{ session('success') }}</p>
    @endif
    @yield('content')
</main>

</body>
</html>