@extends('layouts.cms')
@section('page-title', 'Dasbor CMS')

@section('content')
<div class="space-y-6">

    {{-- Header editorial + aksi cepat --}}
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-stone-900 sm:text-3xl">Dasbor CMS</h1>
            <p class="mt-1 text-sm text-stone-500">Ringkasan konten Teduh — tulis cerita, rawat galeri, lihat hasilnya.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cms.articles.index') }}"
               class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98]">Tulis artikel</a>
            <a href="{{ route('cms.gallery.index') }}"
               class="rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-bold text-stone-700 transition hover:border-emerald-400 hover:text-emerald-800">Kelola galeri</a>
            <a href="{{ route('artikel.index') }}" target="_blank" rel="noopener"
               class="rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-bold text-stone-700 transition hover:border-emerald-400 hover:text-emerald-800">Lihat halaman publik</a>
        </div>
    </header>

    {{-- Ledger: statistik inline dengan hairline divider (bukan kotak-kotak) --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="grid grid-cols-2 divide-y divide-stone-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <p class="text-2xl font-bold tabular-nums text-emerald-800">{{ $stats['articles_published'] }}</p>
                <p class="mt-0.5 text-xs text-stone-500">Artikel terbit</p>
            </div>
            <div class="px-5 py-4">
                <p class="text-2xl font-bold tabular-nums text-stone-700">{{ $stats['articles_draft'] }}</p>
                <p class="mt-0.5 text-xs text-stone-500">Draf belum tayang</p>
            </div>
            <div class="px-5 py-4">
                <p class="text-2xl font-bold tabular-nums text-stone-700">{{ $stats['articles_total'] }}</p>
                <p class="mt-0.5 text-xs text-stone-500">Total artikel</p>
            </div>
            <div class="px-5 py-4">
                <p class="text-2xl font-bold tabular-nums text-stone-700">{{ $stats['gallery_total'] }}</p>
                <p class="mt-0.5 text-xs text-stone-500">Foto galeri</p>
            </div>
        </div>
    </section>

    {{-- Area kerja: artikel (2/3) + galeri (1/3) --}}
    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Artikel terbaru --}}
        <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between border-b border-stone-100 px-5 py-3">
                <h2 class="font-display text-base font-semibold text-stone-900">Artikel terbaru</h2>
                <a href="{{ route('cms.articles.index') }}" class="text-xs font-bold text-emerald-700 transition hover:text-emerald-900">Semua artikel</a>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($latestArticles as $article)
                    @php
                        // Konvensi app-wide: label status badge KAPITAL
                        // (samakan dengan tabel artikel & badge voucher/user).
                        $status = ! $article->is_published
                            ? ['label' => 'DRAF', 'dot' => 'bg-stone-400']
                            : ($article->published_at && $article->published_at->toDateString() > now('Asia/Jakarta')->toDateString()
                                ? ['label' => 'TERJADWAL', 'dot' => 'bg-sky-500']
                                : ['label' => 'TERBIT', 'dot' => 'bg-emerald-600']);
                    @endphp
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('cms.articles.index', ['edit' => $article->id]) }}"
                               class="block truncate font-display text-sm font-semibold text-stone-900 transition hover:text-emerald-800">{{ $article->title }}</a>
                            <p class="mt-0.5 text-[11px] text-stone-400">
                                {{ $article->published_at?->translatedFormat('d M Y') ?? 'tanpa tanggal' }}
                                @if($article->user) · {{ $article->user->name }} @endif
                                @if($article->category) · {{ \App\Models\Article::CATEGORIES[$article->category] ?? $article->category }} @endif
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-[11px] font-semibold text-stone-600">
                            <span class="h-1.5 w-1.5 rounded-full {{ $status['dot'] }}"></span>{{ $status['label'] }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-stone-400">
                        Belum ada artikel. <a href="{{ route('cms.articles.index') }}" class="font-bold text-emerald-700 hover:underline">Tulis yang pertama</a>.
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Galeri terbaru --}}
        <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-stone-100 px-5 py-3">
                <h2 class="font-display text-base font-semibold text-stone-900">Galeri terbaru</h2>
                <a href="{{ route('cms.gallery.index') }}" class="text-xs font-bold text-emerald-700 transition hover:text-emerald-900">Kelola</a>
            </div>
            @if($latestGallery->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-stone-400">
                    Galeri kosong. <a href="{{ route('cms.gallery.index') }}" class="font-bold text-emerald-700 hover:underline">Unggah foto pertama</a>.
                </p>
            @else
                <div class="grid grid-cols-3 gap-2 px-5 py-4">
                    @foreach($latestGallery as $item)
                        <img src="{{ $item->url() }}" alt="{{ $item->caption ?: 'Foto galeri' }}" loading="lazy"
                             title="{{ $item->caption ?: '' }}"
                             class="aspect-square w-full rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
@endsection