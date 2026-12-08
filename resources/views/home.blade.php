@extends('layouts.app')
@section('title', 'Beranda — SIRESTEDUH')

@push('head')
    <meta name="description" content="Teduh Glamping & Pos Registrasi Pendakian Gunung Raung Sumberwringin — destinasi wisata alam berkonsep pedesaan di kaki Gunung Raung, Kab. Bondowoso: glamping tepi sungai, sendang alami, Teduh Café, dan aula. Reservasi online 24 jam via SIRESTEDUH.">
@endpush

@section('content')
<div class="space-y-16 sm:space-y-20">

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden rounded-xl bg-emerald-950 text-white shadow-2xl">
        {{-- Foto latar dari galeri unit (self-hosted); gradient emerald bila belum ada foto --}}
        @if($heroImageUrl)
            <img src="{{ $heroImageUrl }}" alt="Suasana glamping BUMDes Wisata Teduh"
                 class="absolute inset-0 h-full w-full object-cover" loading="eager">
            <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/95 via-emerald-950/80 to-emerald-900/45"></div>
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-800"></div>
        @endif

        {{-- Pendar teduh di sudut kiri bawah --}}
        <div class="absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-lime-400/10 blur-3xl"></div>

        {{-- Konten: editorial rata kiri — tipografi Fraunces berbicara sendiri --}}
        <div class="relative z-10 px-5 py-20 sm:px-8 sm:py-24 lg:px-12 lg:py-28">
            <div class="max-w-2xl">
                <h1 class="font-display text-4xl font-semibold leading-[1.08] sm:text-5xl lg:text-6xl">
                    Pergi ke alam,<br>pulang dengan cerita.
                </h1>

                <p class="mt-6 max-w-xl text-base leading-relaxed text-emerald-100/90 sm:text-lg">
                    Glamping, aula, alat wisata, dan tiket masuk &mdash; pesan online, pembayaran diverifikasi cepat, check-in cukup scan QR e-ticket.
                </p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('checkout') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-lime-400 px-7 py-3.5 text-base font-bold text-emerald-950 shadow-lg shadow-lime-500/25 transition hover:bg-lime-300 active:scale-95">
                        <x-icon name="tent" class="w-5 h-5" />
                        Reservasi Menginap
                    </a>
                    <a href="#ketersediaan"
                       class="inline-flex items-center justify-center rounded-xl border-2 border-white/25 bg-white/5 px-7 py-3.5 text-base font-bold text-white backdrop-blur-sm transition hover:bg-white/15 active:scale-95">
                        Cek Ketersediaan
                    </a>
                </div>

                {{-- Penanda kepercayaan --}}
                <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-2.5 text-sm font-medium text-emerald-100/75">
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-5 w-5 text-lime-300" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                        </svg>
                        Konfirmasi Cepat
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-5 w-5 text-lime-300" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M5 4a2 2 0 012-2h6a2 2 0 012 2v14l-5-2.5L5 18V4z"/>
                        </svg>
                        E-ticket QR
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg class="h-5 w-5 text-lime-300" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                        </svg>
                        Pembayaran Aman
                    </span>
                </div>
            </div>
        </div>

        {{-- Bottom Wave --}}
        <div class="absolute bottom-0 left-0 right-0">
            <svg viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 120L60 105C120 90 240 60 360 45C480 30 600 30 720 37.5C840 45 960 60 1080 67.5C1200 75 1320 75 1380 75L1440 75V120H0Z" fill="rgb(249 250 251)"/>
            </svg>
        </div>
    </section>

    {{-- ================= STATS ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-6xl">
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                {{-- Stat 1: Units --}}
                <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition-all duration-300 hover:border-emerald-300 hover:shadow-xl">
                    <div class="absolute inset-0 bg-gradient-to-br from-emerald-50 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                    <div class="relative">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-emerald-100">
                            <x-icon name="tent" class="w-7 h-7 text-emerald-600" />
                        </div>
                        <p class="mb-1 text-3xl font-extrabold text-emerald-950">{{ $unitCount }}</p>
                        <p class="text-sm font-semibold text-gray-600">Unit Tersedia</p>
                        <p class="mt-2 text-xs text-gray-500">Glamping, Aula, Alat Wisata</p>
                    </div>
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
        </div>
    </section>

    {{-- ================= FEATURES ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-6xl">
            <div class="mb-10 text-center">
                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Fitur Unggulan
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Sistem reservasi yang dirancang untuk pengalaman terbaik Anda
                </p>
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
                    Cek ketersediaan glamping &amp; aula sebelum booking — setiap tanggal menampilkan sisa slot: chip <b class="text-emerald-700">hijau</b> untuk glamping, chip <b class="text-sky-700">biru</b> untuk aula.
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
                             :title="day.day + ': glamping ' + day.glamping + ' slot · aula ' + day.aula + ' slot'">
                            {{-- Nomor tanggal diwarnai sesuai status sel; hari ini = chip emerald filled --}}
                            <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold tabular-nums sm:h-8 sm:w-8 sm:text-base"
                                  :class="dayNumberClass(day)"
                                  x-text="day.day"></span>
                            {{-- Hari lampau: tanpa badge (redup klasik) --}}
                            {{-- Kedua tipe habis --}}
                            <span x-show="day.date >= todayISO && day.glamping <= 0 && day.aula <= 0"
                                  class="rounded bg-rose-600 px-1 py-0.5 text-[8px] font-extrabold text-white sm:text-[9px]">PENUH</span>
                            {{-- Sisa slot per tipe: chip hijau=glamping, biru=aula, rose=tipe itu habis --}}
                            <span x-show="day.date >= todayISO && (day.glamping > 0 || day.aula > 0)"
                                  class="flex items-center gap-0.5 sm:gap-1">
                                <span class="rounded px-[3px] py-0.5 text-[9px] font-bold tabular-nums sm:px-1.5 sm:text-xs"
                                      :class="day.glamping > 0 ? 'bg-emerald-600 text-white' : 'bg-rose-200 text-rose-800'"
                                      x-text="day.glamping"></span>
                                <span class="rounded px-[3px] py-0.5 text-[9px] font-bold tabular-nums sm:px-1.5 sm:text-xs"
                                      :class="day.aula > 0 ? 'bg-sky-600 text-white' : 'bg-rose-200 text-rose-800'"
                                      x-text="day.aula"></span>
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
                    <span class="inline-flex items-center gap-1.5"><span class="rounded bg-emerald-600 px-1.5 py-0.5 font-bold tabular-nums text-white">6</span> sisa glamping</span>
                    <span class="inline-flex items-center gap-1.5"><span class="rounded bg-sky-600 px-1.5 py-0.5 font-bold tabular-nums text-white">1</span> sisa aula</span>
                    <span class="inline-flex items-center gap-1.5"><span class="rounded bg-rose-200 px-1.5 py-0.5 font-bold tabular-nums text-rose-800">0</span> tipe penuh</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-4 w-4 rounded-full bg-emerald-600"></span> hari ini</span>
                    <span class="text-gray-400">Kapasitas: glamping <b x-text="totals.glamping"></b> slot · aula <b x-text="totals.aula"></b> slot</span>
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
                <div class="mb-6 text-center">
                    <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Kata Tamu</h2>
                    <p class="mx-auto max-w-2xl text-base text-gray-600">
                        Ulasan jujur dari tamu yang sudah berkunjung — langsung dari sistem reservasi kami.
                    </p>
                </div>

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
            </div>
        </section>
    @endif

    {{-- ================= MENU MAKANAN & MINUMAN ================= --}}
    <section id="menu" class="px-4" x-data="{ menuOpen: true, activeCategory: 'makanan' }">
        <div class="mx-auto max-w-6xl">
            {{-- Toggle Button --}}
            <div class="mb-4 text-center">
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
                </div>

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
        </div>
    </section>

    {{-- ================= GALLERY ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-6xl">
            <div class="mb-8 text-center">
                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Suasana di Teduh
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Lihat keindahan alam dan fasilitas yang tersedia di BUMDes Wisata Teduh
                </p>
            </div>
            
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
        </div>
    </section>

    {{-- ================= DAYA TARIK & FASILITAS ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-6xl">
            <div class="mb-8 text-center">
                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Daya Tarik &amp; Fasilitas
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Destinasi wisata alam &amp; area berkemah berkonsep pedesaan di kaki Gunung Raung —
                    ramah keluarga, dikelola BUMDes setempat
                </p>
            </div>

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
        </div>
    </section>

    {{-- ================= LOCATION & MAP ================= --}}
    <section class="bg-gradient-to-br from-emerald-50 to-lime-50 px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <div class="mb-8 text-center">
                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Bagaimana Cara ke Sana?
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Di kaki Gunung Raung — sekaligus pos registrasi pendakian jalur Sumberwringin
                </p>
            </div>
            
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
        </div>
    </section>

    {{-- ================= HOW IT WORKS ================= --}}
    <section class="bg-gradient-to-br from-emerald-50 to-lime-50 px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <div class="mb-12 text-center">
                <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                    Cara Pesan
                </h2>
                <p class="mx-auto max-w-2xl text-base text-gray-600">
                    Tiga langkah sederhana, liburan Anda siap
                </p>
            </div>
            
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
        </div>
    </section>

    {{-- ================= CONTACT ================= --}}
    <section class="px-4">
        <div class="mx-auto max-w-4xl">
            <div class="rounded-xl border border-emerald-200 bg-white p-8 shadow-lg sm:p-12">
                <div class="mb-8 text-center">
                    <h2 class="mb-3 font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">
                        Ada Pertanyaan?
                    </h2>
                    <p class="mx-auto max-w-2xl text-base text-gray-600">
                        Tim kami siap membantu Anda. Hubungi via WhatsApp, atau kunjungi langsung lokasi kami.
                    </p>
                </div>
                
                <div class="grid gap-6 sm:grid-cols-3">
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
                </div>
                
                {{-- Social Media (Optional) --}}
                <div class="mt-8 border-t border-gray-200 pt-8">
                    <p class="mb-4 text-center text-sm font-semibold text-gray-700">Follow Social Media Kami</p>
                    <div class="flex justify-center gap-4">
                        <a href="#" class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition-all duration-200 hover:bg-emerald-100 hover:text-emerald-600" aria-label="Instagram">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.012 3.252 0 4.771 1.699 4.872 4.75.096 1.265.012 4.85.012 4.85 0 3.252-1.699 4.771-4.75 4.872-1.265.096-4.85.012-4.85.012-3.252 0-4.771-1.699-4.872-4.75-.096-1.265-.012-4.85-.012-4.85 0-3.252 1.699-4.771 4.75-4.872 1.265-.096 4.85-.012 4.85-.012zM12 0c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948s.014 3.667.072 4.947c.2 4.358 2.618 6.78 6.98 6.98 1.281.059 1.689.073 4.948.073s3.667-.014 4.947-.072c4.358-.2 6.78-2.618 6.98-6.98.059-1.281.073-1.689.073-4.948s-.014-3.667-.072-4.947c-.2-4.358-2.618-6.78-6.98-6.98C15.667.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
                            </svg>
                        </a>
                        <a href="#" class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition-all duration-200 hover:bg-emerald-100 hover:text-emerald-600" aria-label="Facebook">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.128 11.854v-8.385H7.078v-3.47h3.05V9.356c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                        </a>
                        <a href="#" class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition-all duration-200 hover:bg-emerald-100 hover:text-emerald-600" aria-label="TikTok">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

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


    {{-- ================= FOOTER ================= --}}
    <footer class="border-t border-gray-200 bg-white px-4 py-12">
        <div class="mx-auto max-w-6xl">
            <div class="grid gap-8 md:grid-cols-4">
                {{-- Brand --}}
                <div class="md:col-span-2">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white">
                            <x-icon name="tent" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">SIRESTEDUH</h3>
                            <p class="text-sm text-gray-600">BUMDes Wisata Teduh</p>
                        </div>
                    </div>
                    <p class="mb-4 text-sm leading-relaxed text-gray-600">
                        Sistem reservasi online untuk glamping, aula, alat wisata, dan tiket masuk. 
                        Pesan mudah, bayar aman, e-ticket instan.
                    </p>
                    <div class="flex gap-3">
                        <a href="#" class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition hover:bg-emerald-100 hover:text-emerald-600" aria-label="Instagram">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.012 3.252 0 4.771 1.699 4.872 4.75.096 1.265.012 4.85.012 4.85 0 3.252-1.699 4.771-4.75 4.872-1.265.096-4.85.012-4.85.012-3.252 0-4.771-1.699-4.872-4.75-.096-1.265-.012-4.85-.012-4.85 0-3.252 1.699-4.771 4.75-4.872 1.265-.096 4.85-.012 4.85-.012zM12 0c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948s.014 3.667.072 4.947c.2 4.358 2.618 6.78 6.98 6.98 1.281.059 1.689.073 4.948.073s3.667-.014 4.947-.072c4.358-.2 6.78-2.618 6.98-6.98.059-1.281.073-1.689.073-4.948s-.014-3.667-.072-4.947c-.2-4.358-2.618-6.78-6.98-6.98C15.667.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
                            </svg>
                        </a>
                        <a href="#" class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition hover:bg-emerald-100 hover:text-emerald-600" aria-label="Facebook">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.128 11.854v-8.385H7.078v-3.47h3.05V9.356c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                        </a>
                        <a href="#" class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition hover:bg-emerald-100 hover:text-emerald-600" aria-label="TikTok">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/>
                            </svg>
                        </a>
                    </div>
                </div>
                
                {{-- Quick Links --}}
                <div>
                    <h4 class="mb-4 text-sm font-bold text-gray-900">Menu</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="/" class="text-gray-600 transition hover:text-emerald-600">Beranda</a></li>
                        <li><a href="{{ route('checkout') }}" class="text-gray-600 transition hover:text-emerald-600">Reservasi</a></li>
                        <li><a href="{{ route('ticket.index') }}" class="text-gray-600 transition hover:text-emerald-600">Tiket Masuk</a></li>
                        <li><a href="{{ route('status.search') }}" class="text-gray-600 transition hover:text-emerald-600">Cek Status</a></li>
                    </ul>
                </div>
                
                {{-- Contact --}}
                <div>
                    <h4 class="mb-4 text-sm font-bold text-gray-900">Kontak</h4>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-center gap-2">
                            <x-icon name="map-pin" class="w-4 h-4 shrink-0 text-emerald-600" />
                            <span>Dusun Linggusari, Desa Rejo Agung, Kec. Sumberwringin, Kab. Bondowoso</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-icon name="phone" class="w-4 h-4 shrink-0 text-emerald-600" />
                            <span>{{ config('services.payment.whatsapp') }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-icon name="clock" class="w-4 h-4 shrink-0 text-emerald-600" />
                            <span>{{ $openingHours['weekday'] }} WIB</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            {{-- Bottom Bar --}}
            <div class="mt-8 border-t border-gray-200 pt-8">
                <div class="flex flex-col items-center justify-between gap-4 sm:flex-row">
                    <p class="text-sm text-gray-600">
                        &copy; {{ date('Y') }} SIRESTEDUH — BUMDes Wisata Teduh. All rights reserved.
                    </p>
                    <div class="flex gap-6 text-sm">
                        <a href="#" class="text-gray-600 transition hover:text-emerald-600">Privacy Policy</a>
                        <a href="#" class="text-gray-600 transition hover:text-emerald-600">Terms of Service</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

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
        totals: { glamping: 0, aula: 0 },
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

        cellClass(day) {
            // Pewarnaan penuh per status (bukan polosan): hijau tersedia,
            // kuning terbatas, merah penuh, abu lampau. Hari ini mendapat
            // ring emerald di ATAS status apa pun (ring tidak bentrok dengan
            // border-color utility), plus chip nomor filled.
            if (day.date < this.todayISO) {
                return 'border-gray-200 bg-gray-100';
            }
            let status;
            if (day.glamping <= 0 && day.aula <= 0) {
                status = 'border-rose-300 bg-rose-100';
            } else if (day.glamping <= 0 || day.aula <= 0) {
                status = 'border-amber-300 bg-amber-100';
            } else {
                status = 'border-emerald-300 bg-emerald-100';
            }
            if (day.date === this.todayISO) {
                status += ' ring-2 ring-emerald-500';
            } else if (day.glamping > 0 && day.aula > 0) {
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
            if (day.glamping <= 0 && day.aula <= 0) {
                return 'text-rose-700';
            }
            if (day.glamping <= 0 || day.aula <= 0) {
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
                    this.totals = data.totals || { glamping: 0, aula: 0 };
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
