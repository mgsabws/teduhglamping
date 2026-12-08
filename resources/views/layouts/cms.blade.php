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

<nav class="bg-emerald-950 text-white shadow-md" aria-label="Navigasi CMS">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
        <div class="flex items-center gap-2 sm:gap-4">
            <span class="whitespace-nowrap text-sm font-extrabold tracking-tight">🌿 SIRESTEDUH <span class="font-semibold text-emerald-300">CMS</span></span>
            <div class="flex items-center gap-1">
                @php
                    $cmsTabs = [
                        ['label' => '🏠 Dasbor', 'route' => 'cms.dashboard', 'pattern' => 'cms.dashboard'],
                        ['label' => '📝 Artikel', 'route' => 'cms.articles.index', 'pattern' => 'cms.articles.*'],
                        ['label' => '🖼️ Galeri', 'route' => 'cms.gallery.index', 'pattern' => 'cms.gallery.*'],
                    ];
                @endphp
                @foreach($cmsTabs as $tab)
                    @php
                        // Selalu bentuk blok: directive php satu-baris bisa tertelan
                        // regex penyimpanan blok Blade bila ada token serupa di komentar.
                        $tabActive = request()->routeIs($tab['pattern']);
                    @endphp
                    <a href="{{ route($tab['route']) }}"
                       class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition sm:text-xs {{ $tabActive ? 'bg-emerald-800 text-lime-200' : 'text-emerald-100 hover:bg-emerald-900' }}">{{ $tab['label'] }}</a>
                @endforeach
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="hidden max-w-32 truncate text-[11px] font-semibold text-emerald-200 sm:inline">{{ auth()->user()?->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-emerald-700 px-2 py-1 text-[10px] font-bold text-emerald-200 transition hover:bg-emerald-800">Keluar</button>
            </form>
        </div>
    </div>
</nav>

<main class="mx-auto max-w-6xl px-4 py-6">
    @if(session('success'))
        <p class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-700">✅ {{ session('success') }}</p>
    @endif
    @yield('content')
</main>

</body>
</html>