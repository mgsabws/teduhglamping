@extends('layouts.app')

@section('title', $article->title.' — SIRESTEDUH')

@section('content')
<div class="min-h-screen bg-[#FAFAF7] pb-16">
    {{-- Cover --}}
    @if($article->coverUrl())
        <div class="mx-auto max-w-4xl px-4 pt-8 sm:px-6">
            <img src="{{ $article->coverUrl() }}" alt="{{ $article->title }}"
                 class="max-h-[26rem] w-full rounded-2xl object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
        </div>
    @endif

    <div class="mx-auto max-w-2xl px-4 pt-8 sm:px-6">
        @if(! $article->isLive())
            <p class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-800">
                👁️ Pratinjau {{ $article->published_at && $article->published_at->toDateString() > now('Asia/Jakarta')->toDateString() ? 'TERJADWAL' : 'DRAF' }} — artikel ini belum tayang untuk publik.
            </p>
        @endif

        <p class="text-xs font-semibold text-stone-500">
            {{ $article->published_at?->translatedFormat('d F Y') }}
            @if($article->category) · {{ \App\Models\Article::CATEGORIES[$article->category] ?? $article->category }} @endif
            · {{ $article->readingTimeMinutes() }} mnt baca
            @if($article->reads_count > 0) · dibaca {{ $article->reads_count }}× @endif
            @if($article->user) · oleh {{ $article->user->name }} @endif
        </p>

        <h1 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-[#14231A] sm:text-4xl">
            {{ $article->title }}
        </h1>

        @if($article->excerpt)
            <p class="mt-4 text-base leading-relaxed text-stone-600 sm:text-lg">{{ $article->excerpt }}</p>
        @endif

        {{-- Badan artikel: HTML tersanitasi (editor gaya Word CMS) atau teks
             polos warisan (di-escape) — deteksi tag block pertama --}}
        @php
            $bodyHasMarkup = str_contains($article->body, '<') && strip_tags($article->body) !== $article->body;
        @endphp
        @if($bodyHasMarkup)
            <div class="article-body mt-6 text-[15px] leading-relaxed text-stone-700 sm:text-base">
                {!! $article->body !!}
            </div>
        @else
            <div class="mt-6 space-y-4 text-[15px] leading-relaxed text-stone-700 sm:text-base">
                @foreach($article->paragraphs() as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>
        @endif

        {{-- Foto tambahan artikel --}}
        @if($article->images->isNotEmpty())
            <div class="mt-8">
                <h2 class="font-display text-lg font-semibold text-stone-900">Foto</h2>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach($article->images as $img)
                        <img src="{{ route('storage.fallback', ['path' => $img->path], false) }}" alt="{{ $img->alt ?: 'Foto artikel' }}" loading="lazy"
                             class="aspect-[4/3] w-full rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Bagikan via WhatsApp (suara brand) --}}
        <div class="mt-8 flex items-center gap-3 border-t border-stone-200 pt-6">
            <a href="https://wa.me/?text={{ urlencode($article->title.' — '.url(route('artikel.show', $article->slug))) }}"
               target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-xl bg-[#2F6B4F] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#255840]">
                💬 Bagikan via WhatsApp
            </a>
            <a href="{{ route('artikel.index') }}" class="text-sm font-semibold text-stone-500 hover:text-[#2F6B4F]">← Semua artikel</a>
        </div>

        {{-- Baca juga --}}
        @if($related->isNotEmpty())
            <div class="mt-10">
                <h2 class="font-display text-xl font-bold text-[#14231A]">Baca juga</h2>
                <div class="mt-4 space-y-3">
                    @foreach($related as $other)
                        <a href="{{ route('artikel.show', $other->slug) }}"
                           class="flex items-center gap-3 rounded-xl border border-stone-200 bg-white p-3 transition hover:border-[#2F6B4F]/40">
                            @if($other->coverUrl())
                                <img src="{{ $other->coverUrl() }}" alt="" loading="lazy"
                                     class="h-14 w-20 shrink-0 rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                            @endif
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold text-stone-500">{{ $other->published_at?->translatedFormat('d M Y') }}</p>
                                <p class="truncate font-display text-sm font-bold text-[#14231A]">{{ $other->title }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection