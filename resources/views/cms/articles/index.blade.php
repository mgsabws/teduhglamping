@extends('layouts.app')

@section('title', 'Artikel — SIRESTEDUH')

@section('content')
<div class="min-h-screen bg-[#FAFAF7] pb-16">
    <div class="mx-auto max-w-5xl px-4 pt-10 sm:px-6">

        {{-- Kepala editorial --}}
        <header class="mb-10 max-w-2xl">
            <h1 class="font-display text-3xl font-bold tracking-tight text-[#14231A] sm:text-4xl">Cerita dari Teduh</h1>
            <p class="mt-3 text-sm leading-relaxed text-stone-600 sm:text-base">
                Catatan perjalanan, tips berkemah di kaki Gunung Raung, dan kabar dari wisata alam BUMDes Wisata Teduh.
            </p>
        </header>

        @if($articles->isEmpty())
            <div class="rounded-2xl border border-stone-200 bg-white px-6 py-12 text-center">
                <p class="text-3xl">🍃</p>
                <p class="mt-3 text-sm font-semibold text-stone-600">Belum ada artikel terbit</p>
                <p class="mt-1 text-xs text-stone-400">Cerita pertama akan muncul di sini segera.</p>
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
                        {{ $featured->published_at?->translatedFormat('d F Y') }}
                        @if($featured->user) · oleh {{ $featured->user->name }} @endif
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
                            <p class="text-[11px] font-semibold text-stone-500">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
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
        @endif

        {{-- Tautan galeri --}}
        <p class="mt-10 text-center text-xs text-stone-500">
            Lihat kumpulan foto destinasi di <a href="{{ route('galeri.index') }}" class="font-bold text-[#2F6B4F] hover:underline">Galeri Teduh</a>
        </p>
    </div>
</div>
@endsection