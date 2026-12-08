@extends('layouts.cms')
@section('page-title', 'Dasbor CMS')

@section('content')
<div class="space-y-5">

    {{-- Hero sapaan --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-800 via-emerald-950 to-stone-950 px-5 py-5 text-white shadow-lg sm:px-6">
        <div class="relative flex min-w-0 items-center gap-3.5">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-emerald-300/30 backdrop-blur">🌿</span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">Pengelola konten SIRESTEDUH</p>
                <h1 class="mt-0.5 font-display text-xl font-semibold sm:text-2xl">Dasbor CMS</h1>
                <p class="mt-0.5 text-xs text-emerald-100/80">Ringkasan artikel & galeri — tautan cepat ke kelola konten</p>
            </div>
        </div>
    </section>

    {{-- Kartu statistik --}}
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-600">Artikel terbit</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-900">{{ $stats['articles_published'] }}</p>
            <p class="text-[10px] text-emerald-600/70">tampil di /artikel</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-amber-600">Draf</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-amber-900">{{ $stats['articles_draft'] }}</p>
            <p class="text-[10px] text-amber-600/70">belum tayang</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-500">Total artikel</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-stone-800">{{ $stats['articles_total'] }}</p>
            <p class="text-[10px] text-stone-400">semua status</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-500">Foto galeri</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-stone-800">{{ $stats['gallery_total'] }}</p>
            <p class="text-[10px] text-stone-400">tampil di /galeri</p>
        </div>
    </section>

    {{-- Pintasan --}}
    <section class="flex flex-wrap gap-2">
        <a href="{{ route('cms.articles.index') }}" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98]">✍️ Kelola artikel</a>
        <a href="{{ route('cms.gallery.index') }}" class="rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 transition hover:bg-emerald-50">🖼️ Kelola galeri</a>
        <a href="{{ route('artikel.index') }}" target="_blank" rel="noopener" class="rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-bold text-stone-600 transition hover:bg-stone-50">👁️ Lihat halaman publik</a>
    </section>

    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Artikel terbaru --}}
        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-100 px-5 py-3">
                <h2 class="text-sm font-bold text-stone-800">📝 Artikel terbaru</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($latestArticles as $article)
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-stone-800">{{ $article->title }}</p>
                            <p class="text-[10px] text-stone-400">
                                {{ $article->published_at?->translatedFormat('d M Y') ?? 'tanpa tanggal' }}
                                @if($article->user) · {{ $article->user->name }} @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            @if(! $article->is_published)
                                <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[9px] font-bold text-stone-500 ring-1 ring-stone-200">DRAF</span>
                            @elseif($article->published_at && $article->published_at->toDateString() > now('Asia/Jakarta')->toDateString())
                                <span class="rounded-full bg-sky-100 px-2 py-0.5 text-[9px] font-bold text-sky-700 ring-1 ring-sky-200">TERJADWAL</span>
                            @else
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-bold text-emerald-700 ring-1 ring-emerald-200">TERBIT</span>
                            @endif
                            <a href="{{ route('cms.articles.index', ['edit' => $article->id]) }}"
                               class="rounded-lg border border-stone-200 px-2 py-1 text-[10px] font-bold text-stone-600 transition hover:border-emerald-300 hover:text-emerald-700">Edit</a>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-stone-400">Belum ada artikel.</p>
                @endforelse
            </div>
        </section>

        {{-- Galeri terbaru --}}
        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-100 px-5 py-3">
                <h2 class="text-sm font-bold text-stone-800">🖼️ Foto galeri terbaru</h2>
            </div>
            @if($latestGallery->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-stone-400">Galeri kosong.</p>
            @else
                <div class="grid grid-cols-4 gap-2 px-5 py-4">
                    @foreach($latestGallery as $item)
                        <img src="{{ $item->url() }}" alt="{{ $item->caption ?: 'Foto galeri' }}" loading="lazy"
                             title="{{ $item->caption ?: '' }}"
                             class="aspect-square w-full rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                    @endforeach
                </div>
                <p class="px-5 pb-4 text-[10px] text-stone-400">
                    <a href="{{ route('cms.gallery.index') }}" class="font-bold text-emerald-700 hover:underline">Kelola galeri →</a>
                </p>
            @endif
        </section>
    </div>
</div>
@endsection