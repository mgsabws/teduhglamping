@extends('layouts.app')

@section('title', 'Artikel — SIRESTEDUH')

@section('content')
<div class="min-h-screen bg-[#FAFAF7] pb-16">
    <div class="mx-auto max-w-5xl px-4 pt-10 sm:px-6">

        {{-- Kepala editorial --}}
        <header class="mb-6 max-w-2xl">
            <h1 class="font-display text-3xl font-bold tracking-tight text-[#14231A] sm:text-4xl">Cerita dari Teduh</h1>
            <p class="mt-3 text-sm leading-relaxed text-stone-600 sm:text-base">
                Catatan perjalanan, tips berkemah di kaki Gunung Raung, dan kabar dari wisata alam BUMDes Wisata Teduh.
            </p>
        </header>

        {{-- Filter kategori + pencarian --}}
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('artikel.index', array_filter(['q' => $q ?: null])) }}"
                   class="rounded-full px-3 py-1.5 text-xs font-bold transition {{ $category === '' ? 'bg-[#2F6B4F] text-white' : 'border border-stone-300 bg-white text-stone-600 hover:border-[#2F6B4F]' }}">Semua</a>
                @foreach(\App\Models\Article::CATEGORIES as $key => $label)
                    <a href="{{ route('artikel.index', array_filter(['category' => $key, 'q' => $q ?: null])) }}"
                       class="rounded-full px-3 py-1.5 text-xs font-bold transition {{ $category === $key ? 'bg-[#2F6B4F] text-white' : 'border border-stone-300 bg-white text-stone-600 hover:border-[#2F6B4F]' }}">{{ $label }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('artikel.index') }}" class="flex items-center gap-2">
                @if($category !== '')<input type="hidden" name="category" value="{{ $category }}">@endif
                <input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari artikel…"
                       class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-[#2F6B4F] focus:ring-2 focus:ring-[#2F6B4F]/20 sm:w-56">
                <button type="submit" class="shrink-0 rounded-xl bg-[#2F6B4F] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#255840]">Cari</button>
            </form>
        </div>

        @if($articles->isEmpty())
            <div class="rounded-2xl border border-stone-200 bg-white px-6 py-12 text-center">
                <p class="text-3xl">🍃</p>
                <p class="mt-3 text-sm font-semibold text-stone-600">
                    {{ $q !== '' || $category !== '' ? 'Tidak ada artikel yang cocok' : 'Belum ada artikel terbit' }}
                </p>
                <p class="mt-1 text-xs text-stone-400">
                    {{ $q !== '' || $category !== '' ? 'Coba kata kunci atau kategori lain.' : 'Cerita pertama akan muncul di sini segera.' }}
                </p>
            </div>
        @else
            {{-- Sorotan: split cover + teks --}}
            <article class="mb-10 grid gap-6 md:grid-cols-2 md:items-center">
                <a href="{{ route('artikel.show', $featured->slug) }}" class="block overflow-hidden rounded-2xl">
                    @if($featured->coverUrl())
                        <img src="{{ $featured->coverUrl() }}" alt="{{ $featured->title }}" loading="lazy"
                             class="aspect-[4/3] w-full object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition hover:scale-[1.02]">
                    @else
                        <div class="flex aspect-[4/3] items-center justify-center rounded-2xl bg-[#E8EDE6] text-4xl">🌿</div>
                    @endif
                </a>
                <div>
                    <p class="text-xs font-semibold text-stone-500">
                        @if($featured->is_pinned)<span class="mr-1 rounded-full bg-lime-300/60 px-2 py-0.5 text-[10px] font-bold text-emerald-900">Unggulan</span>@endif
                        {{ $featured->published_at?->translatedFormat('d F Y') }}
                        @if($featured->category) · {{ \App\Models\Article::CATEGORIES[$featured->category] ?? $featured->category }} @endif
                        · {{ $featured->readingTimeMinutes() }} mnt baca
                    </p>
                    <h2 class="mt-2 font-display text-2xl font-bold leading-snug text-[#14231A] sm:text-3xl">
                        <a href="{{ route('artikel.show', $featured->slug) }}" class="hover:text-[#2F6B4F]">{{ $featured->title }}</a>
                    </h2>
                    @if($featured->excerpt)
                        <p class="mt-3 text-sm leading-relaxed text-stone-600">{{ $featured->excerpt }}</p>
                    @endif
                    <a href="{{ route('artikel.show', $featured->slug) }}"
                       class="mt-4 inline-block rounded-xl bg-[#2F6B4F] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#255840]">
                        Baca artikel
                    </a>
                </div>
            </article>

            {{-- Daftar horizontal --}}
            <div class="space-y-4">
                @foreach($rest as $article)
                    <article class="flex gap-4 rounded-2xl border border-stone-200 bg-white p-3 sm:gap-5 sm:p-4">
                        <a href="{{ route('artikel.show', $article->slug) }}" class="block shrink-0 overflow-hidden rounded-xl">
                            @if($article->coverUrl())
                                <img src="{{ $article->coverUrl() }}" alt="{{ $article->title }}" loading="lazy"
                                     class="h-24 w-32 object-cover outline outline-1 outline-offset-[-1px] outline-black/10 sm:h-28 sm:w-40">
                            @else
                                <div class="flex h-24 w-32 items-center justify-center rounded-xl bg-[#E8EDE6] text-2xl sm:h-28 sm:w-40">🌿</div>
                            @endif
                        </a>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-stone-500">
                                @if($article->is_pinned)<span class="mr-1 rounded-full bg-lime-300/60 px-1.5 py-0.5 text-[9px] font-bold text-emerald-900">Unggulan</span>@endif
                                {{ $article->published_at?->translatedFormat('d F Y') }}
                                @if($article->category) · {{ \App\Models\Article::CATEGORIES[$article->category] ?? $article->category }} @endif
                                · {{ $article->readingTimeMinutes() }} mnt
                            </p>
                            <h3 class="mt-1 font-display text-lg font-bold leading-snug text-[#14231A]">
                                <a href="{{ route('artikel.show', $article->slug) }}" class="hover:text-[#2F6B4F]">{{ $article->title }}</a>
                            </h3>
                            @if($article->excerpt)
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-stone-500 sm:text-sm">{{ $article->excerpt }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Paginasi (9/halaman) --}}
            @if($articles->hasPages())
                <div class="mt-10">{!! $articles->links() !!}</div>
            @endif
        @endif

        {{-- Tautan galeri --}}
        <p class="mt-10 text-center text-xs text-stone-500">
            Lihat kumpulan foto destinasi di <a href="{{ route('galeri.index') }}" class="font-bold text-[#2F6B4F] hover:underline">Galeri Teduh</a>
        </p>
    </div>
</div>
@endsection