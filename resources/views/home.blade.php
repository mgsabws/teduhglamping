@extends('layouts.app')
@section('title', 'Beranda — SIRESTEDUH')

@push('head')
    <meta name="description" content="Teduh Glamping & Pos Registrasi Pendakian Gunung Raung Sumberwringin — destinasi wisata alam berkonsep pedesaan di kaki Gunung Raung, Kab. Bondowoso: glamping tepi sungai, sendang alami, Teduh Café, dan aula. Reservasi online 24 jam via SIRESTEDUH.">
    {{-- Widget embed resmi Instagram (blockquote .instagram-media) — hanya
         dimuat bila owner menyematkan postingan IG di CMS → Pengaturan --}}
    @if(($socialEmbeds['instagram'] ?? null))
        <script async src="https://www.instagram.com/embed.js"></script>
    @endif
@endpush

@section('content')
<div class="space-y-16 sm:space-y-20">

    {{-- ================= HERO ================= --}}
    {{-- Mewah & editorial: foto brand cottage A-frame full-bleed di mobile,
         tipografi Fraunces besar, aksen garis emas, fade kabut ke halaman
         (pengganti wave). Gradient emerald bila foto belum ada. --}}
    <section class="relative -mx-4 flex min-h-[600px] overflow-hidden bg-emerald-950 text-white shadow-2xl sm:mx-0 sm:min-h-[640px] sm:rounded-2xl lg:min-h-[700px]">
        @if($heroImageUrl)
            <img src="{{ $heroImageUrl }}"
                 @if($heroImageSmUrl) srcset="{{ $heroImageSmUrl }} 1200w, {{ $heroImageUrl }} 2000w" sizes="100vw" @endif
                 alt="Deretan cottage A-frame kayu BUMDes Wisata Teduh di tengah hutan kaki Gunung Raung"
                 class="absolute inset-0 h-full w-full object-cover object-center" loading="eager" fetchpriority="high">
            {{-- Kabut emerald: teks rata kiri terbaca, foto tetap bernafas di kanan --}}
            <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/70 to-emerald-900/25"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/55 via-transparent to-emerald-950/25"></div>
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-800"></div>
        @endif

        {{-- Konten editorial rata kiri — tipografi Fraunces berbicara sendiri --}}
        <div class="relative z-10 mx-auto flex w-full max-w-7xl items-center px-5 py-24 sm:px-8 sm:py-28 lg:px-12 lg:py-32">
            <div class="max-w-3xl">
                {{-- Garis emas tipis — penanda editorial, bukan dekorasi --}}
                <div class="mb-7 h-px w-16 bg-amber-200/70"></div>
                <p class="mb-4 font-display text-sm italic tracking-wide text-emerald-100/70">
                    Kaki Gunung Raung &middot; Sumberwringin, Bondowoso
                </p>

                {{-- Judul owner: ikhtiar duniawi vs jiwa yang ditenangkan --}}
                <h1 class="font-display text-[1.7rem] font-semibold leading-[1.2] sm:text-3xl lg:text-4xl">
                    Pergi untuk berikhtiar di dunia luar,<br>pulang untuk menenangkan jiwa.
                </h1>

                <p class="mt-6 max-w-2xl text-base leading-relaxed text-emerald-100/90 sm:text-lg">
                    Teduh &mdash; ruang hening di kaki Raung yang sarat wibawa semesta dan
                    sakralnya warisan Nyonteng Kolbuk. Tempat melepas apa yang bukan kuasa
                    kita, berserah pada ketetapan-Nya, dan menyelami rasa syukur di antara
                    kabut serta bisikan alam yang menjaga marwah leluhur.
                </p>

                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-emerald-100/75 sm:text-base">
                    Sederhanakan langkahmu menuju jeda: glamping, aula, alat wisata, hingga
                    tiket masuk bisa dipesan online. Verifikasi cepat, tiba tinggal scan QR
                    e-ticket, agar waktumu utuh untuk bertafakur menyatu dengan semesta.
                </p>

                <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('checkout') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-50 px-7 py-3.5 text-base font-bold text-emerald-950 shadow-lg shadow-emerald-950/40 transition hover:bg-white active:scale-95">
                        <x-icon name="tent" class="w-5 h-5" />
                        Reservasi Menginap
                    </a>
                    <a href="#ketersediaan"
                       class="inline-flex items-center justify-center rounded-xl border border-white/30 bg-white/5 px-7 py-3.5 text-base font-bold text-white backdrop-blur-sm transition hover:border-white/50 hover:bg-white/15 active:scale-95">
                        Cek Ketersediaan
                    </a>
                </div>

                {{-- Penanda kepercayaan — ringan dengan aksen emas --}}
                <div class="mt-12 flex flex-wrap items-center gap-x-6 gap-y-2.5 text-[13px] font-medium text-emerald-100/80">
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 text-amber-200" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                        </svg>
                        Konfirmasi Cepat
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 text-amber-200" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M5 4a2 2 0 012-2h6a2 2 0 012 2v14l-5-2.5L5 18V4z"/>
                        </svg>
                        E-ticket QR
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 text-amber-200" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                        </svg>
                        Pembayaran Aman
                    </span>
                </div>
            </div>
        </div>

        {{-- Fade kabut ke halaman berikutnya --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-b from-transparent to-gray-50"></div>
    </section>

    {{-- ================= PROMO VOUCHER (publik) ================= --}}
    {{-- Hanya tampil saat ada voucher aktif, berlaku hari ini (WIB), kuota > 0. --}}
    @if($promoVoucher)
        @php
            $promoShareText = '🎟️ Promo SIRESTEDUH! Kode '.$promoVoucher->code.' — '.$promoVoucher->summaryLabel().'. Kuota terbatas, pakai di halaman checkout reservasi online: '.route('checkout');
        @endphp
        <section class="px-4">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-700">🎟️ Promo tersedia</p>
                    <p class="mt-1 text-sm text-stone-700">
                        Kode <span class="font-mono font-bold text-emerald-800">{{ $promoVoucher->code }}</span>
                        &mdash; {{ $promoVoucher->summaryLabel() }}. Masukkan di halaman checkout reservasi online.
                    </p>
                </div>
                <button type="button" onclick="copySiresPromo()"
                        class="inline-flex shrink-0 items-center justify-center rounded-xl border border-amber-300 bg-white px-4 py-2.5 text-sm font-bold text-amber-800 transition hover:bg-amber-100 active:scale-95">
                    Salin teks promo
                </button>
            </div>
        </section>
        <script>
            function copySiresPromo() {
                navigator.clipboard.writeText(@json($promoShareText))
                    .then(function () { alert('Teks promo disalin — tempel di TikTok/media sosial Anda.'); })
                    .catch(function () { alert('Gagal menyalin. Kode voucher: ' + @json($promoVoucher->code)); });
            }
        </script>
    @endif

    {{-- ================= CERITA & GALERI (CMS) ================= --}}
    @if($latestArticles->isNotEmpty() || $galleryStrip->isNotEmpty())
        <section id="cerita" class="scroll-mt-24 px-4 py-14 sm:py-16">
            <div class="mx-auto max-w-6xl">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Cerita dari Teduh</h2>
                        <p class="mt-2 text-sm text-stone-600">Catatan perjalanan & potret destinasi dari kaki Gunung Raung.</p>
                    </div>
                    <a href="{{ route('artikel.index') }}" class="rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-bold text-emerald-800 transition hover:border-emerald-400 hover:bg-emerald-50">Semua artikel</a>
                </div>

                @if($latestArticles->isNotEmpty())
                    @php
                        $featuredArticle = $latestArticles->first();
                        $restArticles = $latestArticles->skip(1);
                    @endphp

                    {{-- Artikel terbaru #1: featured card lebar (paling atas) --}}
                    <a href="{{ route('artikel.show', $featuredArticle->slug) }}"
                       class="group mt-8 grid overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:shadow-md md:grid-cols-2">
                        @if($featuredArticle->coverUrl())
                            <img src="{{ $featuredArticle->coverUrl() }}" alt="{{ $featuredArticle->title }}" loading="lazy"
                                 class="aspect-[16/10] w-full object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition group-hover:scale-[1.02] md:aspect-auto md:h-full">
                        @else
                            <div class="flex aspect-[16/10] items-center justify-center bg-[#E8EDE6] text-3xl md:aspect-auto md:h-full">🌿</div>
                        @endif
                        <div class="flex flex-col justify-center p-6 sm:p-8">
                            <p class="text-[11px] font-semibold text-stone-500">
                                {{ $featuredArticle->published_at?->translatedFormat('d F Y') }}
                                @if($featuredArticle->category) · {{ \App\Models\Article::CATEGORIES[$featuredArticle->category] ?? $featuredArticle->category }} @endif
                            </p>
                            <h3 class="mt-2 font-display text-2xl font-semibold leading-snug text-emerald-950 group-hover:text-emerald-700 sm:text-3xl">
                                {{ $featuredArticle->title }}
                            </h3>
                            @if($featuredArticle->excerpt)
                                <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-stone-500">{{ $featuredArticle->excerpt }}</p>
                            @endif
                            <span class="mt-4 text-xs font-bold text-emerald-700 group-hover:underline">Baca artikel</span>
                        </div>
                    </a>

                    {{-- Artikel terbaru #2-#5: grid ringkas --}}
                    @if($restArticles->isNotEmpty())
                        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach($restArticles as $article)
                                <a href="{{ route('artikel.show', $article->slug) }}"
                                   class="group overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:shadow-md">
                                    @if($article->coverUrl())
                                        <img src="{{ $article->coverUrl() }}" alt="{{ $article->title }}" loading="lazy"
                                             class="aspect-[16/10] w-full object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition group-hover:scale-[1.02]">
                                    @else
                                        <div class="flex aspect-[16/10] items-center justify-center bg-[#E8EDE6] text-3xl">🌿</div>
                                    @endif
                                    <div class="p-4">
                                        <p class="text-[11px] font-semibold text-stone-500">{{ $article->published_at?->translatedFormat('d F Y') }}</p>
                                        <h3 class="mt-1 font-display text-base font-semibold leading-snug text-emerald-950 group-hover:text-emerald-700">{{ $article->title }}</h3>
                                        @if($article->excerpt)
                                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-stone-500">{{ $article->excerpt }}</p>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endif

                {{-- Artikel lain (di bawah 5 terbaru): daftar ringkas judul + tanggal --}}
                @if($olderArticles->isNotEmpty())
                    <div class="mt-6 rounded-2xl border border-stone-200 bg-white px-5 py-4">
                        <p class="text-sm font-semibold text-stone-600">Artikel lain</p>
                        <ul class="mt-1 divide-y divide-stone-100">
                            @foreach($olderArticles as $other)
                                <li>
                                    <a href="{{ route('artikel.show', $other->slug) }}"
                                       class="group flex items-center justify-between gap-3 py-2.5">
                                        <span class="truncate font-display text-sm font-semibold text-stone-800 transition group-hover:text-emerald-700">{{ $other->title }}</span>
                                        <span class="shrink-0 text-[11px] text-stone-400">{{ $other->published_at?->translatedFormat('d M Y') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($galleryStrip->isNotEmpty())
                    <div class="mt-8">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-stone-600">Galeri</p>
                            <a href="{{ route('galeri.index') }}" class="text-sm font-bold text-emerald-700 hover:underline">Lihat galeri penuh</a>
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6">
                            @foreach($galleryStrip as $shot)
                                <a href="{{ route('galeri.index') }}" class="overflow-hidden rounded-xl">
                                    <img src="{{ $shot->url() }}" alt="{{ $shot->caption ?: 'Foto galeri Teduh' }}" loading="lazy"
                                         class="aspect-square w-full object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition hover:opacity-90">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ================= STATS ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-6xl">
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                {{-- Stat 1: Units --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-emerald-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-emerald-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <details class="group" open>
            <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-emerald-100"">

                            <x-icon name="tent" class="w-7 h-7 text-emerald-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">{{ $unitCount }}</p>
                        <p class="text-sm font-semibold text-gray-600">Unit Tersedia</p>
                        <p class="mt-2 text-xs text-gray-500">Glamping, Aula, Alat Wisata</p>
                    <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                    <span class="group-open:hidden">Buka bagian ini</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </summary>

                </div>
                
                {{-- Stat 2: Packages --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-lime-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-lime-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-lime-100">
                            <x-icon name="package" class="w-7 h-7 text-lime-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">{{ $packageCount }}</p>
                        <p class="text-sm font-semibold text-gray-600">Paket Sewa</p>
                        <p class="mt-2 text-xs text-gray-500">Berbagai durasi & fasilitas</p>
                    </div>
                </div>
                
                {{-- Stat 3: Bookings --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-blue-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-blue-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-blue-100">
                            <x-icon name="clipboard" class="w-7 h-7 text-blue-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">{{ $reservationCount }}</p>
                        <p class="text-sm font-semibold text-gray-600">Total Booking</p>
                        <p class="mt-2 text-xs text-gray-500">Reservasi telah dibuat</p>
                    </div>
                </div>
                
                {{-- Stat 4: Customers --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-purple-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-purple-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-purple-100">
                            <x-icon name="users" class="w-7 h-7 text-purple-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">{{ $visitorCount }}</p>
                        <p class="text-sm font-semibold text-gray-600">Total Customers</p>
                        <p class="mt-2 text-xs text-gray-500">Pengunjung terdaftar</p>
                    </div>
                </div>
                
                {{-- Stat 5: Products --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-amber-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-amber-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-amber-100">
                            <x-icon name="utensils" class="w-7 h-7 text-amber-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">{{ $productCount }}</p>
                        <p class="text-sm font-semibold text-gray-600">Menu & Produk</p>
                        <p class="mt-2 text-xs text-gray-500">Makanan, minuman, tiket</p>
                    </div>
                </div>
                
                {{-- Stat 6: Support --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-teal-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-teal-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-teal-100">
                            <x-icon name="chat-bubble" class="w-7 h-7 text-teal-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">24/7</p>
                        <p class="text-sm font-semibold text-gray-600">Dukungan</p>
                        <p class="mt-2 text-xs text-gray-500">WhatsApp &amp; Teduh Bot</p>
                    </div>
                </div>
            </div>
            </details>
</div>
    </section>

    {{-- ================= UNITS ================= --}}
    <section id="unit-tersedia" class="scroll-mt-24 px-4">
        <div class="mx-auto max-w-6xl">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="mb-2 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                        Unit Tersedia
                    </h2>
                    <p class="max-w-2xl text-base text-gray-600">
                        Glamping, aula, dan alat wisata untuk pengalaman terbaik di Teduh
                    </p>
                </div>
                <a href="{{ route('checkout') }}"
                   class="inline-flex items-center gap-2 rounded-xl border-2 border-emerald-600 bg-emerald-50 px-5 py-2.5 text-sm font-bold text-emerald-700 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-100 hover:shadow-md">
                    Cek Ketersediaan
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            </div>

            {{-- Filter Tabs --}}
            <div class="mb-6 flex gap-2 overflow-x-auto pb-2" x-data="{ activeFilter: 'all' }">
                <template x-for="filter in [
                    { value: 'all', label: 'Semua', icon: 'sparkles' },
                    { value: 'glamping', label: 'Glamping', icon: 'tent' },
                    { value: 'aula', label: 'Aula', icon: 'building' },
                    { value: 'alat_wisata', label: 'Alat Wisata', icon: 'mountain' }
                ]" :key="filter.value">
                    <button 
                        type="button"
                        @click="activeFilter = filter.value"
                        :class="activeFilter === filter.value 
                            ? 'border-emerald-600 bg-emerald-600 text-white shadow-md' 
                            : 'border-gray-300 bg-white text-gray-700 hover:border-emerald-400 hover:text-emerald-600'"
                        class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 px-4 py-2 text-sm font-bold transition-all duration-200"
                    >
                        <span x-html="filterIcon(filter.icon)"></span>
                        <span x-text="filter.label"></span>
                    </button>
                </template>
            </div>

            {{-- Unit Grid --}}
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" x-data="unitList()" x-init="load()">
                <template x-for="(unit, index) in filteredUnits" :key="unit.id">
                    <article 
                        class="group flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition-all duration-300 hover:border-emerald-300 hover:shadow-2xl"
                        :style="'animation-delay: ' + (index * 100) + 'ms'"
                    >
                        {{-- Unit Image --}}
                        <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-emerald-100 via-emerald-50 to-amber-50">
                            <template x-if="unit.images?.length">
                                <img 
                                    loading="lazy" 
                                    :src="unit.images[0].url" 
                                    :alt="unit.name"
                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110 outline outline-1 -outline-offset-1 outline-black/10"
                                >
                            </template>
                            <template x-if="!unit.images?.length">
                                <div class="flex h-full w-full items-center justify-center opacity-60" x-html="typeIcon(unit.type, 'w-16 h-16')"></div>
                            </template>
                            
                            {{-- Type Badge --}}
                            <div class="absolute left-3 top-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-emerald-900 shadow-md backdrop-blur-sm">
                                    <span x-html="typeIcon(unit.type, 'w-3.5 h-3.5')"></span>
                                    <span x-text="typeLabel(unit.type)"></span>
                                </span>
                            </div>
                            
                            {{-- Stock Badge --}}
                            <div class="absolute right-3 top-3" x-show="Number(unit.stock) <= 0">
                                <span class="rounded-full bg-rose-600 px-3 py-1.5 text-xs font-bold text-white shadow-md">
                                    Stok Habis
                                </span>
                            </div>
                            
                            {{-- Capacity Badge --}}
                            <div class="absolute bottom-3 left-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-black/60 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-sm">
                                    <x-icon name="users" class="w-3.5 h-3.5" /> <span x-text="unit.capacity"></span> orang
                                </span>
                            </div>
                        </div>

                        {{-- Unit Info --}}
                        <div class="flex flex-1 flex-col p-5">
                            <h3 class="mb-2 text-lg font-bold leading-snug text-gray-900 transition-colors group-hover:text-emerald-700" x-text="unit.name"></h3>
                            
                            <p x-show="unit.description" class="mb-3 line-clamp-2 text-sm leading-relaxed text-gray-600" x-text="unit.description"></p>
                            
                            <div class="mb-4 flex items-baseline gap-2">
                                <span class="text-2xl font-extrabold text-emerald-700" x-text="formatIDR(unit.price)"></span>
                                <span class="text-sm font-semibold text-gray-500" x-text="priceSuffix(unit.type)"></span>
                            </div>
                            
                            <div class="mt-auto">
                                <a 
                                    :href="'{{ route('checkout') }}?unit_id=' + encodeURIComponent(unit.id)"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-md transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-700 hover:shadow-lg active:translate-y-0"
                                >
                                    Reservasi Sekarang
                                    <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </article>
                </template>
                
                {{-- Empty State --}}
                <div x-show="!loading && units.length === 0" class="col-span-full rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-xl bg-white shadow-sm">
                        <x-icon name="tent" class="w-10 h-10 text-emerald-600" />
                    </div>
                    <p class="mb-2 text-lg font-bold text-gray-700">Katalog unit belum tersedia</p>
                    <p class="mx-auto max-w-md text-sm text-gray-500">
                        Belum ada unit yang ditampilkan saat ini. Silakan hubungi pengelola atau coba lagi nanti.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= KALENDER KETERSEDIAAN ================= --}}
    <section id="ketersediaan" class="scroll-mt-24 px-4">
        <div class="mx-auto max-w-6xl" x-data="availabilityCalendar()" x-init="init()">
            <div class="mb-6 text-center">
                <span class="inline-flex items-center gap-2 rounded-full border-2 border-emerald-200 bg-emerald-50 px-4 py-1.5 text-xs font-bold text-emerald-700 mb-3">
                    📅 Langsung dari sistem reservasi
                </span>
                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Ketersediaan Bulan Ini</h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Cek ketersediaan semua produk sewa sebelum booking — setiap tanggal menampilkan sisa slot per tipe: <b class="text-emerald-700">hijau</b> glamping, <b class="text-sky-700">biru</b> aula, <b class="text-amber-600">oranye</b> alat wisata.
                </p>
            </div>

            <div class="mx-auto max-w-3xl rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm sm:p-6">
                {{-- Navigasi bulan — label Fraunces: satu momen display di section ini --}}
                <div class="mb-4 flex items-center justify-center gap-3 sm:mb-5">
                    <button type="button" @click="shift(-1)" aria-label="Bulan sebelumnya"
                            class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-200 text-emerald-700 transition hover:bg-emerald-50 active:scale-95">&lsaquo;</button>
                    <span class="min-w-[11rem] text-center font-display text-lg font-semibold tracking-tight text-emerald-950 sm:text-xl" x-text="monthLabel()"></span>
                    <button type="button" @click="shift(1)" aria-label="Bulan berikutnya"
                            class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-200 text-emerald-700 transition hover:bg-emerald-50 active:scale-95">&rsaquo;</button>
                </div>

                {{-- Header hari (Senin dulu; Minggu rose — konvensi kalender) --}}
                <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-semibold sm:gap-2 sm:text-[11px]">
                    <span class="text-gray-400">Sen</span>
                    <span class="text-gray-400">Sel</span>
                    <span class="text-gray-400">Rab</span>
                    <span class="text-gray-400">Kam</span>
                    <span class="text-gray-400">Jum</span>
                    <span class="text-gray-400">Sab</span>
                    <span class="text-rose-400">Min</span>
                </div>

                {{-- Sel hari — anatomi kalender reservasi: chip tanggal, badge sisa slot --}}
                <div class="mt-1.5 grid grid-cols-7 gap-1.5 sm:gap-2" x-show="!loading && !error">
                    <template x-for="blank in leadingBlanks" :key="'b' + blank"><span></span></template>
                    <template x-for="day in days" :key="day.date">
                        <div class="flex aspect-[4/5] flex-col items-center justify-center gap-1 rounded-lg border p-0.5 transition sm:aspect-square sm:p-1"
                             :class="cellClass(day)"
                             :title="dayTitle(day)">
                            {{-- Nomor tanggal diwarnai sesuai status sel; hari ini = chip emerald filled --}}
                            <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold tabular-nums sm:h-8 sm:w-8 sm:text-base"
                                  :class="dayNumberClass(day)"
                                  x-text="day.day"></span>
                            {{-- Hari lampau: tanpa badge (redup klasik) --}}
                            {{-- Semua tipe habis --}}
                            <span x-show="day.date >= todayISO && allFull(day)"
                                  class="rounded bg-rose-600 px-1 py-0.5 text-[8px] font-extrabold text-white sm:text-[9px]">PENUH</span>
                            {{-- Sisa slot per tipe (dinamis: tipe baru otomatis tampil) --}}
                            <span x-show="day.date >= todayISO && anyAvailable(day)"
                                  class="flex flex-wrap items-center justify-center gap-0.5 sm:gap-1">
                                <template x-for="type in types" :key="type">
                                    <span class="rounded px-[3px] py-0.5 text-[9px] font-bold tabular-nums sm:px-1.5 sm:text-xs"
                                          :class="(day[type] ?? 0) > 0 ? typeClass(type) : 'bg-rose-200 text-rose-800'"
                                          x-text="day[type] ?? 0"></span>
                                </template>
                            </span>
                        </div>
                    </template>
                </div>

                <div x-show="loading" class="py-10 text-center text-sm text-gray-400">Memuat kalender…</div>
                <div x-show="error" x-cloak class="py-10 text-center text-sm text-red-500" x-text="error"></div>

                {{-- Legenda --}}
                <div class="mt-4 flex flex-wrap items-center justify-center gap-x-3 gap-y-1.5 text-[10px] font-medium text-gray-600 sm:text-[11px]">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded border border-emerald-300 bg-emerald-100"></span> tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded border border-amber-300 bg-amber-100"></span> terbatas</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded border border-rose-300 bg-rose-100"></span> penuh</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded border border-gray-200 bg-gray-100"></span> lampau</span>
                    <template x-for="type in types" :key="'legend-'+type">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="rounded px-1.5 py-0.5 font-bold tabular-nums text-white" :class="typeClass(type)" x-text="totals[type] ?? 0"></span>
                            <span x-text="typeLabel(type)"></span>
                        </span>
                    </template>
                    <span class="inline-flex items-center gap-1.5"><span class="rounded bg-rose-200 px-1.5 py-0.5 font-bold tabular-nums text-rose-800">0</span> tipe penuh</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-4 w-4 rounded-full bg-emerald-600"></span> hari ini</span>
                </div>

                <div class="mt-5 text-center">
                    <a href="{{ route('checkout') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-bold text-white shadow-md shadow-emerald-700/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-800">
                        Booking Sekarang
                    </a>
                </div>
            </div>
        </div>
    </section>


    @if($featuredReviews->isNotEmpty())
        {{-- ================= KATA TAMU (TESTIMONI) ================= --}}
        <section id="ulasan" class="scroll-mt-24 px-4">
            <div class="mx-auto max-w-6xl">
                <details class="group">
            <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden mb-6 text-center"">

                    <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Kata Tamu</h2>
                    <p class="mx-auto max-w-2xl text-base text-gray-600">
                        Ulasan jujur dari tamu yang sudah berkunjung — langsung dari sistem reservasi kami.
                    </p>
                <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                    <span class="group-open:hidden">Buka bagian ini</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </summary>


                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($featuredReviews as $review)
                        <figure class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm tracking-wide text-amber-400" aria-label="{{ $review->rating }} dari 5 bintang">
                                    {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                                </span>
                                <time class="text-[10px] text-gray-400" datetime="{{ $review->created_at?->toDateString() }}">
                                    {{ $review->created_at?->translatedFormat('d M Y') }}
                                </time>
                            </div>
                            <blockquote class="mt-3 text-sm leading-relaxed text-gray-700">
                                &ldquo;{{ $review->comment }}&rdquo;
                            </blockquote>
                            <figcaption class="mt-3 flex items-center gap-2 border-t border-gray-100 pt-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">
                                    {{ \Illuminate\Support\Str::substr($review->reservation?->visitor?->name ?? '?', 0, 1) }}
                                </span>
                                <span class="text-xs font-semibold text-gray-600">{{ $review->reservation?->visitor?->name ?? 'Tamu' }}</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </details>
</div>
        </section>
    @endif


    {{-- ================= MENU MAKANAN & MINUMAN ================= --}}
    <section id="menu" class="px-4" x-data="{ menuOpen: true, activeCategory: 'makanan' }">
        <div class="mx-auto max-w-6xl">
            {{-- Toggle Button --}}
            <details class="group">
            <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden mb-4 text-center"">

                <button 
                    @click="menuOpen = !menuOpen"
                    class="inline-flex items-center gap-2 rounded-xl border-2 border-emerald-600 bg-emerald-50 px-6 py-3 text-sm font-bold text-emerald-700 transition-all duration-200 hover:bg-emerald-100 hover:shadow-md"
                >
                    <span x-text="menuOpen ? '▲ Tutup Menu' : '▼ Lihat Menu Makanan & Minuman'"></span>
                </button>
            </div>

            {{-- Collapsible Content --}}
            <div x-show="menuOpen" x-cloak>
                <div class="mb-8 text-center">
                    <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                        Menu Makanan & Minuman
                    </h2>
                    <p class="mx-auto max-w-2xl text-base text-gray-600">
                        Nikmati berbagai menu makanan dan minuman segar di BUMDes Wisata Teduh
                    </p>
                <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                    <span class="group-open:hidden">Buka bagian ini</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </summary>


                {{-- Filter Tabs --}}
                <div class="mb-6 flex flex-wrap justify-center gap-2">
                <button 
                    type="button"
                    @click="activeCategory = 'makanan'"
                    :class="activeCategory === 'makanan' 
                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-md' 
                        : 'border-gray-300 bg-white text-gray-700 hover:border-emerald-400 hover:text-emerald-600'"
                    class="inline-flex items-center gap-2 rounded-full border-2 px-5 py-2.5 text-sm font-bold transition-all duration-200"
                >
                    <x-icon name="utensils" class="w-4 h-4" /> Makanan ({{ $menuCategories['makanan']->count() }})
                </button>
                <button 
                    type="button"
                    @click="activeCategory = 'minuman'"
                    :class="activeCategory === 'minuman' 
                        ? 'border-blue-600 bg-blue-600 text-white shadow-md' 
                        : 'border-gray-300 bg-white text-gray-700 hover:border-blue-400 hover:text-blue-600'"
                    class="inline-flex items-center gap-2 rounded-full border-2 px-5 py-2.5 text-sm font-bold transition-all duration-200"
                >
                    <x-icon name="coffee" class="w-4 h-4" /> Minuman ({{ $menuCategories['minuman']->count() }})
                </button>
                <button 
                    type="button"
                    @click="activeCategory = 'souvenir'"
                    :class="activeCategory === 'souvenir' 
                        ? 'border-purple-600 bg-purple-600 text-white shadow-md' 
                        : 'border-gray-300 bg-white text-gray-700 hover:border-purple-400 hover:text-purple-600'"
                    class="inline-flex items-center gap-2 rounded-full border-2 px-5 py-2.5 text-sm font-bold transition-all duration-200"
                >
                    <x-icon name="gift" class="w-4 h-4" /> Souvenir ({{ $menuCategories['souvenir']->count() }})
                </button>
                <button 
                    type="button"
                    @click="activeCategory = 'produk_umkm'"
                    :class="activeCategory === 'produk_umkm' 
                        ? 'border-amber-600 bg-amber-600 text-white shadow-md' 
                        : 'border-gray-300 bg-white text-gray-700 hover:border-amber-400 hover:text-amber-600'"
                    class="inline-flex items-center gap-2 rounded-full border-2 px-5 py-2.5 text-sm font-bold transition-all duration-200"
                >
                    <x-icon name="store" class="w-4 h-4" /> UMKM ({{ $menuCategories['produk_umkm']->count() }})
                </button>
            </div>

            {{-- Makanan Grid --}}
            <div x-show="activeCategory === 'makanan'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($menuCategories['makanan'] as $product)
                    <div class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition-all duration-300 hover:border-emerald-300 hover:shadow-lg">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-emerald-50">
                            @if($product->images->first())
                                <img src="{{ $product->images->first()->url() }}" alt="{{ $product->name }}" loading="lazy"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center">
                                    <x-icon name="utensils" class="h-10 w-10 text-emerald-300" />
                                </div>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="mb-1 text-base font-bold text-gray-900">{{ $product->name }}</h3>
                            <p class="mb-2 text-lg font-extrabold text-emerald-700">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-gray-500">
                                Stok: {{ $product->stock }} tersedia
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Minuman Grid --}}
            <div x-show="activeCategory === 'minuman'" x-cloak class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($menuCategories['minuman'] as $product)
                    <div class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition-all duration-300 hover:border-blue-300 hover:shadow-lg">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-blue-50">
                            @if($product->images->first())
                                <img src="{{ $product->images->first()->url() }}" alt="{{ $product->name }}" loading="lazy"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center">
                                    <x-icon name="coffee" class="h-10 w-10 text-blue-300" />
                                </div>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="mb-1 text-base font-bold text-gray-900">{{ $product->name }}</h3>
                            <p class="mb-2 text-lg font-extrabold text-blue-700">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-gray-500">
                                Stok: {{ $product->stock }} tersedia
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Souvenir Grid --}}
            <div x-show="activeCategory === 'souvenir'" x-cloak class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($menuCategories['souvenir'] as $product)
                    <div class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition-all duration-300 hover:border-purple-300 hover:shadow-lg">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-purple-50">
                            @if($product->images->first())
                                <img src="{{ $product->images->first()->url() }}" alt="{{ $product->name }}" loading="lazy"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center">
                                    <x-icon name="gift" class="h-10 w-10 text-purple-300" />
                                </div>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="mb-1 text-base font-bold text-gray-900">{{ $product->name }}</h3>
                            <p class="mb-2 text-lg font-extrabold text-purple-700">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-gray-500">
                                Stok: {{ $product->stock }} tersedia
                            </p>
                        </div>
                    </div>
                @endforeach
                @if($menuCategories['souvenir']->isEmpty())
                    <p class="col-span-full rounded-xl border-2 border-dashed border-purple-200 bg-purple-50/50 px-6 py-12 text-center text-sm text-purple-400">
                        Belum ada produk suvenir — segera hadir.
                    </p>
                @endif
            </div>

            {{-- UMKM Grid --}}
            <div x-show="activeCategory === 'produk_umkm'" x-cloak class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($menuCategories['produk_umkm'] as $product)
                    <div class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition-all duration-300 hover:border-amber-300 hover:shadow-lg">
                        <div class="aspect-[4/3] w-full overflow-hidden bg-amber-50">
                            @if($product->images->first())
                                <img src="{{ $product->images->first()->url() }}" alt="{{ $product->name }}" loading="lazy"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center">
                                    <x-icon name="store" class="h-10 w-10 text-amber-300" />
                                </div>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="mb-1 text-base font-bold text-gray-900">{{ $product->name }}</h3>
                            <p class="mb-2 text-lg font-extrabold text-amber-700">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-gray-500">
                                Stok: {{ $product->stock }} tersedia
                            </p>
                        </div>
                    </div>
                @endforeach
                @if($menuCategories['produk_umkm']->isEmpty())
                    <p class="col-span-full rounded-xl border-2 border-dashed border-amber-200 bg-amber-50/50 px-6 py-12 text-center text-sm text-amber-500">
                        Belum ada produk UMKM — segera hadir.
                    </p>
                @endif
            </div>

                {{-- Info --}}
                <div class="mt-8 rounded-xl border border-emerald-200 bg-emerald-50 p-6 text-center">
                    <p class="mb-2 text-sm font-semibold text-emerald-900">
                        <x-icon name="light-bulb" class="w-4 h-4 inline-block align-[-3px] mr-0.5 text-emerald-600" /> Menu dapat dipesan saat check-in atau melalui WhatsApp
                    </p>
                    <p class="text-xs text-emerald-700">
                        Semua makanan dan minuman dibuat segar setiap hari dengan bahan lokal berkualitas
                    </p>
                </div>
            </div>
            </details>
</div>
    </section>


    {{-- ================= DAYA TARIK & FASILITAS ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-6xl">
            <details class="group">
            <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden mb-8 text-center"">

                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Daya Tarik &amp; Fasilitas
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Destinasi wisata alam &amp; area berkemah berkonsep pedesaan di kaki Gunung Raung —
                    ramah keluarga, dikelola BUMDes setempat
                </p>
            <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                    <span class="group-open:hidden">Buka bagian ini</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </summary>


            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                    <p class="text-2xl">💧</p>
                    <h3 class="mt-2 text-base font-bold text-gray-900">Sendang &amp; Sungai Alami</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                        Kolam mata air (sendang) dan aliran sungai pegunungan berair jernih serta sejuk, tepat di bawah area tenda.
                    </p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                    <p class="text-2xl">⛺</p>
                    <h3 class="mt-2 text-base font-bold text-gray-900">Glamping di Tepi Sungai</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                        Menginap di tenda glamping maupun kabin kayu bernuansa alam dengan suasana hutan yang asri dan tenang.
                    </p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                    <p class="text-2xl">☕</p>
                    <h3 class="mt-2 text-base font-bold text-gray-900">Teduh Café</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                        Kafe &amp; warung makan dengan kopi Arabika dan Robusta hasil petani lokal, plus hidangan hangat.
                    </p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                    <p class="text-2xl">🔥</p>
                    <h3 class="mt-2 text-base font-bold text-gray-900">Api Unggun &amp; Spot Foto</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                        Area api unggun/bakaran dan sudut-sudut foto menarik untuk liburan keluarga.
                    </p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                    <p class="text-2xl">🕌</p>
                    <h3 class="mt-2 text-base font-bold text-gray-900">Fasilitas Umum</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                        Musala serta toilet/kamar mandi gratis, dilengkapi gazebo di sepanjang area.
                    </p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                    <p class="text-2xl">🏛️</p>
                    <h3 class="mt-2 text-base font-bold text-gray-900">Aula Pertemuan</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                        Aula untuk pertemuan, acara desa, hingga perayaan keluarga — pesan via sistem reservasi.
                    </p>
                </div>
            </div>

            <p class="mt-5 rounded-xl border border-lime-200 bg-lime-50/70 px-4 py-3 text-center text-xs sm:text-sm text-emerald-900">
                🍽️ <strong>Tips:</strong> disarankan tidak membawa makanan dari luar — kafe &amp; warung di dalam area menyajikan menu dengan harga terjangkau.
            </p>
        
            
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($galleryImages as $image)
                    <div class="group relative aspect-[4/3] overflow-hidden rounded-xl border border-gray-200 shadow-sm transition-all duration-300 hover:shadow-xl">
                        <img src="{{ asset('storage/' . $image->path) }}" 
                             alt="{{ $image->imageable->name ?? 'Wisata Teduh' }}"
                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110 outline outline-1 -outline-offset-1 outline-black/10"
                             loading="lazy">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-4 translate-y-full transition-transform duration-300 group-hover:translate-y-0">
                            <p class="text-sm font-bold text-white">{{ $image->imageable->name ?? 'Wisata Teduh' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div class="mt-6 text-center">
                <a href="{{ route('checkout') }}" 
                   class="inline-flex items-center gap-2 rounded-xl border-2 border-emerald-600 bg-emerald-50 px-6 py-3 text-sm font-bold text-emerald-700 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-100 hover:shadow-md">
                    Lihat Semua Unit
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            </div>
            </details>
</div>
    </section>

    {{-- ================= LOCATION & MAP ================= --}}
    <section class="bg-gradient-to-br from-emerald-50 to-lime-50 px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <details class="group">
            <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden mb-8 text-center"">

                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Bagaimana Cara ke Sana?
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Di kaki Gunung Raung — sekaligus pos registrasi pendakian jalur Sumberwringin
                </p>
            <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                    <span class="group-open:hidden">Buka bagian ini</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </summary>

            
            <div class="grid gap-8 lg:grid-cols-2">
                {{-- Map --}}
                <div class="overflow-hidden rounded-xl border border-emerald-200 shadow-lg">
                    <iframe 
                        src="https://www.google.com/maps?q=Teduh+Glamping+Sumberwringin,+Bondowoso,+Jawa+Timur&output=embed" 
                        width="100%" 
                        height="400" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
                
                {{-- Address & Info --}}
                <div class="space-y-6">
                    {{-- Address --}}
                    <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                        <div class="mb-3 flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100">
                                <x-icon name="map-pin" class="w-5 h-5 text-emerald-600" />
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">Alamat</h3>
                        </div>
                        <p class="text-sm leading-relaxed text-gray-600">
                            <strong>BUMDes Wisata Teduh</strong> — Teduh Glamping / Pos Registrasi Raung<br>
                            Dusun Linggusari, Desa Rejo Agung<br>
                            Kecamatan Sumberwringin, Kabupaten Bondowoso<br>
                            Jawa Timur
                        </p>
                        <a href="https://www.google.com/maps/search/?api=1&query=Teduh+Glamping+Sumberwringin+Bondowoso"
                           target="_blank" rel="noopener"
                           class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                            📍 Buka di Google Maps
                        </a>
                    </div>
                    
                    {{-- Directions --}}
                    <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                        <div class="mb-3 flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-lime-100">
                                <x-icon name="car" class="w-5 h-5 text-lime-600" />
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">Cara Menuju Lokasi</h3>
                        </div>
                        <ul class="space-y-2 text-sm text-gray-600">
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-emerald-600">•</span>
                                <span>±45 menit dari pusat Kota Bondowoso</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-emerald-600">•</span>
                                <span>Sepanjang rute tujuan kawasan Kawah Ijen — mudah digabung dalam satu perjalanan</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-emerald-600">•</span>
                                <span>Transportasi: motor/mobil pribadi</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-emerald-600">•</span>
                                <span><strong>Pendaki Gunung Raung:</strong> lokasi ini pos registrasi jalur Sumberwringin — konfirmasi jadwal & biaya ojek pos/rumah singgah saat mendaftar</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 text-emerald-600">•</span>
                                <span>Paling tenang hari kerja/pagi; paling ramai Minggu pagi–siang</span>
                            </li>
                        </ul>
                    </div>
                    
                    {{-- Operating Hours --}}
                    <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                        <div class="mb-3 flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100">
                                <x-icon name="clock" class="w-5 h-5 text-amber-600" />
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">Jam Operasional</h3>
                        </div>
                        <ul class="space-y-2 text-sm text-gray-600">
                            <li class="flex justify-between">
                                <span>Senin - Jumat</span>
                                <span class="font-semibold text-gray-900">{{ $openingHours['weekday'] }} WIB</span>
                            </li>
                            <li class="flex justify-between">
                                <span>Sabtu - Minggu</span>
                                <span class="font-semibold text-gray-900">{{ $openingHours['weekend'] }} WIB</span>
                            </li>
                            <li class="flex justify-between">
                                <span>Check-in</span>
                                <span class="font-semibold text-gray-900">14.00 WIB</span>
                            </li>
                            <li class="flex justify-between">
                                <span>Check-out</span>
                                <span class="font-semibold text-gray-900">12.00 WIB</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        
                
                @php
                    // Kartu sosial hanya tampil bila owner sudah mengisi
                    // tautan via CMS → Pengaturan (data dari PageController).
                    $socialCards = array_filter($socialLinks ?? []);
                @endphp
                <div class="grid gap-6 {{ $socialCards !== [] ? 'sm:grid-cols-2 lg:grid-cols-4' : 'sm:grid-cols-3' }}">
                    {{-- WhatsApp --}}
                    <a href="https://wa.me/{{ '62' . ltrim(preg_replace('/\D/', '', (string) config('services.payment.whatsapp')), '0') }}" 
                       target="_blank" rel="noopener"
                       class="group rounded-xl border-2 border-emerald-200 bg-emerald-50 p-6 text-center transition-all duration-200 hover:border-emerald-400 hover:shadow-lg">
                        <div class="mb-3 flex h-12 w-12 mx-auto items-center justify-center rounded-xl bg-emerald-600 text-white shadow-md">
                            <x-icon name="chat-bubble" class="w-6 h-6" />
                        </div>
                        <h3 class="mb-2 text-lg font-bold text-gray-900">WhatsApp</h3>
                        <p class="mb-3 text-sm text-gray-600">Respon cepat & ramah</p>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700">
                            Chat Sekarang
                            <svg class="h-3 w-3 transition-transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </span>
                    </a>
                    
                    {{-- Lokasi --}}
                    <a href="https://www.google.com/maps/search/?api=1&query=Teduh+Glamping+Sumberwringin+Bondowoso" 
                       target="_blank" rel="noopener"
                       class="group rounded-xl border-2 border-lime-200 bg-lime-50 p-6 text-center transition-all duration-200 hover:border-lime-400 hover:shadow-lg">
                        <div class="mb-3 flex h-12 w-12 mx-auto items-center justify-center rounded-xl bg-lime-600 text-white shadow-md">
                            <x-icon name="map-pin" class="w-6 h-6" />
                        </div>
                        <h3 class="mb-2 text-lg font-bold text-gray-900">Lokasi</h3>
                        <p class="mb-3 text-sm text-gray-600">Sumberwringin, Kab. Bondowoso</p>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-lime-700">
                            Buka di Google Maps
                        </span>
                    </a>
                    
                    {{-- Telepon --}}
                    @php
                        $waNumber = (string) config('services.payment.whatsapp');
                        $waIntl = str_starts_with($waNumber, '0') ? '+62'.substr($waNumber, 1) : $waNumber;
                    @endphp
                    <a href="tel:{{ $waIntl }}" 
                       class="group rounded-xl border-2 border-amber-200 bg-amber-50 p-6 text-center transition-all duration-200 hover:border-amber-400 hover:shadow-lg">
                        <div class="mb-3 flex h-12 w-12 mx-auto items-center justify-center rounded-xl bg-amber-600 text-white shadow-md">
                            <x-icon name="phone" class="w-6 h-6" />
                        </div>
                        <h3 class="mb-2 text-lg font-bold text-gray-900">Telepon / WhatsApp</h3>
                        <p class="mb-3 text-sm text-gray-600">{{ $waNumber }}</p>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-700">
                            Telepon Sekarang
                        </span>
                    </a>

                    {{-- Media sosial resmi (diatur via CMS → Pengaturan) --}}
                    @if($socialCards !== [])
                        <div class="rounded-xl border-2 border-rose-200 bg-rose-50 p-6 text-center transition-all duration-200 hover:border-rose-400 hover:shadow-lg">
                            <div class="mb-3 flex h-12 w-12 mx-auto items-center justify-center rounded-xl bg-rose-600 text-white shadow-md">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </div>
                            <h3 class="mb-2 text-lg font-bold text-gray-900">Media Sosial</h3>
                            <p class="mb-4 text-sm text-gray-600">Ikuti kabar & suasana Teduh</p>
                            <div class="flex items-center justify-center gap-3">
                                @if($socialLinks['instagram'] ?? null)
                                    <a href="{{ $socialLinks['instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram Teduh"
                                       class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 via-rose-500 to-purple-600 text-white shadow-md transition hover:opacity-90 active:scale-95">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                                    </a>
                                @endif
                                @if($socialLinks['tiktok'] ?? null)
                                    <a href="{{ $socialLinks['tiktok'] }}" target="_blank" rel="noopener" aria-label="TikTok Teduh"
                                       class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-900 text-white shadow-md transition hover:opacity-90 active:scale-95">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            </details>
</div>
    </section>

    {{-- ================= HOW IT WORKS ================= --}}
    <section class="bg-gradient-to-br from-emerald-50 to-lime-50 px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <details class="group">
            <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden mb-12 text-center"">

                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Cara Pesan
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Tiga langkah sederhana, liburan Anda siap
                </p>
            <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                    <span class="group-open:hidden">Buka bagian ini</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </summary>

            
            <div class="grid gap-8 md:grid-cols-3">
                {{-- Step 1 --}}
                <div class="relative">
                    <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-xl bg-emerald-600 text-2xl font-bold text-white shadow-lg">
                        1
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm">
                        <x-icon name="calendar" class="w-7 h-7 text-emerald-600" />
                        <h3 class="mb-2 text-lg font-bold text-gray-900">Pilih Tanggal & Unit</h3>
                        <p class="text-sm leading-relaxed text-gray-600">
                            Tentukan tanggal kunjungan, pilih tipe unit (glamping, aula, atau alat wisata) yang tersedia.
                        </p>
                    </div>
                    {{-- Arrow --}}
                    <div class="absolute -right-4 top-1/2 hidden -translate-y-1/2 md:block">
                        <svg class="h-8 w-8 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </div>
                </div>
                
                {{-- Step 2 --}}
                <div class="relative">
                    <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-xl bg-lime-600 text-2xl font-bold text-white shadow-lg">
                        2
                    </div>
                    <div class="rounded-xl border border-lime-200 bg-white p-6 shadow-sm">
                        <x-icon name="user" class="w-7 h-7 text-lime-600" />
                        <h3 class="mb-2 text-lg font-bold text-gray-900">Isi Data Pemesan</h3>
                        <p class="text-sm leading-relaxed text-gray-600">
                            Masukkan nama lengkap dan nomor WhatsApp aktif untuk pengiriman e-ticket.
                        </p>
                    </div>
                    {{-- Arrow --}}
                    <div class="absolute -right-4 top-1/2 hidden -translate-y-1/2 md:block">
                        <svg class="h-8 w-8 text-lime-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </div>
                </div>
                
                {{-- Step 3 --}}
                <div>
                    <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-xl bg-amber-600 text-2xl font-bold text-white shadow-lg">
                        3
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-white p-6 shadow-sm">
                        <x-icon name="credit-card" class="w-7 h-7 text-amber-600" />
                        <h3 class="mb-2 text-lg font-bold text-gray-900">Bayar & Terima Tiket</h3>
                        <p class="text-sm leading-relaxed text-gray-600">
                            Transfer manual atau bayar instan, lalu e-ticket QR dikirim otomatis ke WhatsApp Anda.
                        </p>
                    </div>
                </div>
            </div>
                    <div class="mb-6 mt-10 text-center">
                <h3 class="font-display text-xl font-semibold text-emerald-950">Keunggulan sistem reservasi</h3>
            </div>

            
            <div class="grid gap-6 md:grid-cols-3">
                {{-- Feature 1 --}}
                <div class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-emerald-300 hover:shadow-xl">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-100">
                        <x-icon name="calendar" class="w-6 h-6 text-emerald-600" />
                    </div>
                    <h3 class="mb-2 text-lg font-bold text-gray-900">Ketersediaan Real-time</h3>
                    <p class="text-sm leading-relaxed text-gray-600">
                        Slot unit dan paket dihitung otomatis sesuai tanggal & jam kunjungan. Tidak ada double booking.
                    </p>
                </div>
                
                {{-- Feature 2 --}}
                <div class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-lime-300 hover:shadow-xl">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-lime-100">
                        <x-icon name="ticket" class="w-6 h-6 text-lime-600" />
                    </div>
                    <h3 class="mb-2 text-lg font-bold text-gray-900">E-Ticket QR Instan</h3>
                    <p class="text-sm leading-relaxed text-gray-600">
                        Tiket dikirim ke WhatsApp dan dipindai saat check-in. Tanpa antre, tanpa cetak kertas.
                    </p>
                </div>
                
                {{-- Feature 3 --}}
                <div class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-amber-300 hover:shadow-xl">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100">
                        <x-icon name="credit-card" class="w-6 h-6 text-amber-600" />
                    </div>
                    <h3 class="mb-2 text-lg font-bold text-gray-900">Pembayaran Fleksibel</h3>
                    <p class="text-sm leading-relaxed text-gray-600">
                        Transfer manual dengan unggah bukti, atau pembayaran instan via Midtrans (QRIS, VA, E-Wallet).
                    </p>
                </div>
            </div>
            </details>
</div>
    </section>

    {{-- ================= SOSIAL MEDIA (EMBED RESMI IG & TIKTOK) ================= --}}
    {{-- Tautan profil & konten sematan dikelola via CMS → Pengaturan.
         Postingan IG dirender widget resmi (embed.js); video TikTok iframe
         embed resmi tiktok.com/embed/v2. Section terbuka default agar hasil
         koneksi terlihat; kosong → kartu CTA profil; semuanya kosong →
         section tidak dirender. --}}
    @php
        $hasSocialSection = ($socialLinks['instagram'] ?? null)
            || ($socialLinks['tiktok'] ?? null)
            || ($socialEmbeds['instagram'] ?? null)
            || ($socialEmbeds['tiktok'] ?? null);
    @endphp
    @if($hasSocialSection)
    <section class="bg-gradient-to-br from-stone-50 to-emerald-50/60 px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-5xl">
            <details class="group" open>
                <summary class="block cursor-pointer list-none text-center [&::-webkit-details-marker]:hidden">
                    <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Jejak Teduh di Sosial Media</h2>
                    <p class="mx-auto max-w-2xl text-base text-gray-600">
                        Postingan & video resmi dari Instagram dan TikTok BUMDes Wisata Teduh.
                    </p>
                    <span class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700">
                        <span class="group-open:hidden">Buka bagian ini</span>
                        <span class="hidden group-open:inline">Sembunyikan</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </span>
                </summary>

                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    {{-- Instagram: widget embed resmi postingan --}}
                    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-5 py-3">
                            <span class="flex items-center gap-2.5 text-sm font-bold text-stone-800">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-amber-400 via-rose-500 to-purple-600 text-white">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                                </span>
                                Instagram
                            </span>
                            @if($socialLinks['instagram'] ?? null)
                                <a href="{{ $socialLinks['instagram'] }}" target="_blank" rel="noopener"
                                   class="text-xs font-bold text-emerald-700 transition hover:text-emerald-900">Lihat profil</a>
                            @endif
                        </div>
                        <div class="px-5 py-4">
                            @if($socialEmbeds['instagram'] ?? null)
                                <blockquote class="instagram-media" data-instgrm-permalink="{{ $socialEmbeds['instagram'] }}" data-instgrm-version="14"
                                            style="background:#fff; border:1px solid #dbdbdb; border-radius:12px; margin:0 auto; max-width:100%; min-width:0; width:100%;">
                                    <a href="{{ $socialEmbeds['instagram'] }}" target="_blank" rel="noopener"
                                       class="block px-4 py-3 text-center text-sm font-semibold text-stone-500">Lihat postingan di Instagram</a>
                                </blockquote>
                            @else
                                <p class="py-6 text-center text-sm text-stone-500">
                                    Belum ada postingan tersemat — salin URL postingan IG di <span class="font-semibold">CMS → Pengaturan</span>.
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- TikTok: iframe embed resmi video --}}
                    <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-5 py-3">
                            <span class="flex items-center gap-2.5 text-sm font-bold text-stone-800">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-900 text-white">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                </span>
                                TikTok
                            </span>
                            @if($socialLinks['tiktok'] ?? null)
                                <a href="{{ $socialLinks['tiktok'] }}" target="_blank" rel="noopener"
                                   class="text-xs font-bold text-emerald-700 transition hover:text-emerald-900">Lihat profil</a>
                            @endif
                        </div>
                        <div class="flex justify-center px-5 py-4">
                            @if($socialTiktokEmbedId)
                                <iframe src="https://www.tiktok.com/embed/v2/{{ $socialTiktokEmbedId }}"
                                        style="width:325px;max-width:100%;height:600px;border:0;"
                                        class="rounded-lg" loading="lazy"
                                        allow="encrypted-media; fullscreen" title="Video TikTok Teduh"></iframe>
                            @else
                                <p class="py-6 text-center text-sm text-stone-500">
                                    Belum ada video tersemat — salin URL video TikTok di <span class="font-semibold">CMS → Pengaturan</span>.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </details>
        </div>
    </section>
    @endif

    {{-- ================= CTA ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-4xl">
            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-900 px-8 py-12 text-center text-white shadow-2xl sm:px-12 sm:py-16">
                {{-- Decorative Elements --}}
                <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
                <div class="absolute -bottom-20 -left-20 h-64 w-64 rounded-full bg-teal-400/20 blur-3xl"></div>
                
                <div class="relative z-10">
                    <h2 class="mb-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                        Mulai Rencanakan Liburan Anda
                    </h2>
                    <p class="mx-auto mb-8 max-w-2xl text-base text-emerald-100/90">
                        Pilih unit favorit, isi data, dan selesaikan pembayaran dalam satu alur yang mudah. 
                        E-ticket langsung dikirim ke WhatsApp Anda.
                    </p>
                    
                    <div class="flex flex-col justify-center gap-4 sm:flex-row">
                        <a href="{{ route('checkout') }}" 
                           class="inline-flex items-center justify-center gap-2 rounded-xl bg-lime-400 px-8 py-4 text-base font-bold text-emerald-950 shadow-xl shadow-lime-500/30 transition-all duration-200 hover:bg-lime-300 hover:shadow-2xl">
                            <x-icon name="tent" class="w-5 h-5" /> Mulai Reservasi
                        </a>
                        <a href="https://wa.me/{{ '62' . ltrim(preg_replace('/\D/', '', (string) config('services.payment.whatsapp')), '0') }}" 
                           target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border-2 border-white/30 bg-white/10 px-8 py-4 text-base font-bold text-white backdrop-blur-sm transition-all duration-200 hover:bg-white/20 hover:border-white/50">
                            <x-icon name="chat-bubble" class="w-5 h-5" /> Hubungi Kami
                        </a>
                    </div>
                    
                    <p class="mt-6 text-sm text-emerald-200/70">
                        <x-icon name="check" class="w-4 h-4 inline-block align-[-3px] text-lime-300" /> Konfirmasi cepat &nbsp;&nbsp; <x-icon name="check" class="w-4 h-4 inline-block align-[-3px] text-lime-300" /> E-ticket QR &nbsp;&nbsp; <x-icon name="check" class="w-4 h-4 inline-block align-[-3px] text-lime-300" /> Pembayaran aman
                    </p>
                </div>
            </div>
        </div>
    </section>


</div>

<script>
function filterIcon(name) {
    const icons = {
        sparkles: '<path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/>',
        tent: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4L3 20h18L12 4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l3-5 3 5"/>',
        building: '<path stroke-linecap="round" stroke-linejoin="round" d="M6 22V4a1 1 0 011-1h10a1 1 0 011 1v18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 6h4m-4 4h4m-4 4h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 22h20"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 22v-4h4v4"/>',
        mountain: '<path stroke-linecap="round" stroke-linejoin="round" d="M8 3l4 8 5-5 5 15H2L8 3z"/>'
    };
    return `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${icons[name] || ''}</svg>`;
}

function availabilityCalendar() {
    return {
        month: '',
        days: [],
        totals: { glamping: 0, aula: 0, alat_wisata: 0 },
        loading: true,
        error: '',

        init() {
            // todayISO adalah GETTER (properti) — tanpa tanda kurung.
            // Bug lama: this.todayISO() → TypeError → month '' → klik ‹/›
            // menghasilkan 'NaN-NaN' → label "Invalid Date" + API 422.
            this.month = this.todayISO.slice(0, 7);
            this.load();
        },

        get todayISO() {
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
        },

        monthLabel() {
            if (!this.isValidMonth()) return '';
            const d = new Date(this.month + '-01T00:00:00');
            return isNaN(d.getTime()) ? '' : d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        },

        isValidMonth() {
            return /^\d{4}-\d{2}$/.test(this.month || '');
        },

        shift(offset) {
            // Self-heal: bulan tak valid (mis. sisa bug lama) → reset ke bulan ini.
            if (!this.isValidMonth()) {
                this.month = this.todayISO.slice(0, 7);
            }
            const [y, m] = this.month.split('-').map(Number);
            const d = new Date(y, m - 1 + offset, 1);
            this.month = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            this.load();
        },

        get leadingBlanks() {
            if (!this.month) return [];
            const first = new Date(this.month + '-01T00:00:00');
            // Kalender mulai Senin: (getDay()+6)%7 → Minggu=6, Senin=0.
            return Array.from({ length: (first.getDay() + 6) % 7 });
        },

        // Tipe diambil dari data server — unit baru otomatis ikut tampil.
        get types() {
            return Object.keys(this.totals || {});
        },
        typeClass(type) {
            return ({
                glamping: 'bg-emerald-600 text-white',
                aula: 'bg-sky-600 text-white',
                alat_wisata: 'bg-amber-500 text-white',
            })[type] || 'bg-violet-600 text-white';
        },
        typeLabel(type) {
            return ({
                glamping: 'glamping',
                aula: 'aula',
                alat_wisata: 'alat wisata',
            })[type] || String(type).replaceAll('_', ' ');
        },
        allFull(day) {
            const types = this.types;
            return types.length > 0 && types.every(type => (day[type] ?? 0) <= 0);
        },
        anyAvailable(day) {
            return this.types.some(type => (day[type] ?? 0) > 0);
        },
        someFull(day) {
            return this.types.some(type => (day[type] ?? 0) <= 0);
        },
        dayTitle(day) {
            return day.day + ': ' + this.types
                .map(type => this.typeLabel(type) + ' ' + (day[type] ?? 0) + ' slot')
                .join(' · ');
        },

        cellClass(day) {
            // Pewarnaan penuh per status (bukan polosan): hijau tersedia,
            // kuning terbatas, merah penuh, abu lampau. Hari ini mendapat
            // ring emerald di ATAS status apa pun (ring tidak bentrok dengan
            // border-color utility), plus chip nomor filled.
            if (day.date < this.todayISO) {
                return 'border-gray-200 bg-gray-100';
            }
            let status;
            if (this.allFull(day)) {
                status = 'border-rose-300 bg-rose-100';
            } else if (this.someFull(day)) {
                status = 'border-amber-300 bg-amber-100';
            } else {
                status = 'border-emerald-300 bg-emerald-100';
            }
            if (day.date === this.todayISO) {
                status += ' ring-2 ring-emerald-500';
            } else if (this.anyAvailable(day)) {
                status += ' hover:border-emerald-500';
            }
            return status;
        },

        dayNumberClass(day) {
            // Warna nomor tanggal mengikuti tema selnya.
            if (day.date === this.todayISO) {
                return 'bg-emerald-600 text-white';
            }
            if (day.date < this.todayISO) {
                return 'text-gray-400';
            }
            if (this.allFull(day)) {
                return 'text-rose-700';
            }
            if (this.someFull(day)) {
                return 'text-amber-800';
            }
            return 'text-emerald-800';
        },

        async load() {
            // Self-heal: jangan pernah memanggil API dengan bulan tak valid.
            if (!this.isValidMonth()) {
                this.month = this.todayISO.slice(0, 7);
            }
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch(`/api/availability-calendar?month=${this.month}`, { headers: { Accept: 'application/json' } });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.days = data.days || [];
                    this.totals = data.totals || { glamping: 0, aula: 0, alat_wisata: 0 };
                } else {
                    this.error = data.message || 'Gagal memuat kalender ketersediaan.';
                }
            } catch (e) {
                this.error = 'Gagal memuat kalender. Periksa koneksi Anda.';
            } finally {
                this.loading = false;
            }
        },
    };
}

function unitList() {
    return {
        units: [],
        loading: true,
        error: '',
        typeFilter: 'all',

        async load() {
            this.loading = true;
            this.error = '';
            
            try {
                const response = await fetch('/api/units');
                
                if (!response.ok) {
                    throw new Error('Gagal memuat data unit');
                }
                
                const data = await response.json();
                this.units = data.data || [];
                
            } catch (error) {
                console.error('Error loading units:', error);
                this.error = error.message;
            } finally {
                this.loading = false;
            }
        },

        get filteredUnits() {
            if (this.typeFilter === 'all') {
                return this.units;
            }
            return this.units.filter(unit => unit.type === this.typeFilter);
        },

        typeIcon(type, size = 'w-5 h-5') {
            const icons = {
                'glamping': '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4L3 20h18L12 4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l3-5 3 5"/>',
                'aula': '<path stroke-linecap="round" stroke-linejoin="round" d="M6 22V4a1 1 0 011-1h10a1 1 0 011 1v18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 6h4m-4 4h4m-4 4h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 22h20"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 22v-4h4v4"/>',
                'alat_wisata': '<path stroke-linecap="round" stroke-linejoin="round" d="M8 3l4 8 5-5 5 15H2L8 3z"/>'
            };
            const inner = icons[type] || '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>';
            return `<svg class="${size}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${inner}</svg>`;
        },

        typeLabel(type) {
            const labels = {
                'glamping': 'Glamping',
                'aula': 'Aula',
                'alat_wisata': 'Alat Wisata'
            };
            return labels[type] || type;
        },

        priceSuffix(type) {
            const suffixes = {
                'glamping': '/malam',
                'aula': '/paket',
                'alat_wisata': '/hari'
            };
            return suffixes[type] || '';
        },

        formatIDR(value) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        }
    }
}
</script>
@endsection
