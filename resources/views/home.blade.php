@extends('layouts.app')
@section('title', 'Beranda')

@push('head')
<style>
    @keyframes homeFadeUp {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes homeFade {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .home-anim { opacity: 0; animation: homeFadeUp .6s ease-out forwards; }
    .home-fade { animation: homeFade .45s ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .home-anim, .home-fade { animation: none; opacity: 1; }
    }
</style>
@endpush

@section('content')
<div x-data="unitList()" x-init="load()" class="space-y-12 sm:space-y-16">

    {{-- ================= HERO ================= --}}
    <section class="home-anim relative overflow-hidden rounded-3xl bg-emerald-950 text-white shadow-xl shadow-emerald-950/20" style="animation-delay: 0ms;">
        <img src="https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=1600"
             alt="Suasana alam BUMDes Wisata Teduh" class="absolute inset-0 h-full w-full object-cover opacity-60" loading="eager">
        <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/95 via-emerald-900/85 to-emerald-800/55"></div>
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-40"></div>
        <div class="tech-scan pointer-events-none absolute inset-x-0 top-0 h-24 bg-gradient-to-b from-lime-300/25 to-transparent"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 h-72 w-72 rounded-full bg-teal-300/10 blur-3xl"></div>

        <div class="relative z-10 grid gap-10 px-5 py-10 sm:px-8 sm:py-14 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-12 lg:px-12 lg:py-16">
            <div class="text-center lg:text-left">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.18em] text-lime-200 ring-1 ring-lime-300/30 backdrop-blur sm:text-xs">
                    <span class="tech-dot h-2 w-2 rounded-full bg-lime-400"></span>
                    Sistem Reservasi Online
                </span>

                <h1 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight drop-shadow sm:text-4xl lg:text-5xl">
                    Liburan ke Teduh,<br>
                    <span class="text-tech">tanpa ribet.</span>
                </h1>
                <p class="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-emerald-100/90 sm:text-base lg:mx-0 lg:text-lg">
                    Pesan glamping, aula, alat wisata, dan tiket masuk dalam satu alur. Check-in cukup scan e-ticket QR.
                </p>

                <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start">
                    <a href="{{ route('checkout') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-lime-400 px-6 py-3 text-sm font-extrabold text-emerald-950 shadow-lg shadow-lime-500/20 transition hover:-translate-y-0.5 hover:bg-lime-300 active:translate-y-0 sm:text-base">
                        🏕️ Reservasi Menginap
                    </a>
                    <a href="{{ route('ticket.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/30 bg-white/10 px-6 py-3 text-sm font-extrabold text-white backdrop-blur transition hover:-translate-y-0.5 hover:bg-white/20 active:translate-y-0 sm:text-base">
                        🎫 Beli Tiket Masuk
                    </a>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-[11px] font-semibold text-emerald-100/80 sm:text-xs lg:justify-start">
                    <span class="inline-flex items-center gap-1.5"><span class="text-lime-300">⚡</span> Konfirmasi cepat</span>
                    <span class="inline-flex items-center gap-1.5"><span class="text-lime-300">🎫</span> E-ticket QR</span>
                    <span class="inline-flex items-center gap-1.5"><span class="text-lime-300">🔒</span> Pembayaran aman</span>
                </div>
            </div>

            {{-- Kartu info live --}}
            <div class="mx-auto w-full max-w-md rounded-2xl border border-white/15 bg-white/10 p-4 shadow-2xl backdrop-blur-md sm:p-5 lg:mx-0">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-lime-200">Katalog Unit</p>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-950/40 px-2 py-0.5 text-[10px] font-bold text-emerald-100 ring-1 ring-white/10">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-lime-400"></span> Live
                    </span>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    <div class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/10">
                        <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-100/70">Unit</p>
                        <p class="mt-0.5 text-lg font-extrabold tabular-nums" x-text="loading ? '…' : units.length"></p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/10">
                        <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-100/70">Tipe</p>
                        <p class="mt-0.5 text-lg font-extrabold tabular-nums" x-text="loading ? '…' : availableTypes.length"></p>
                    </div>
                    <div class="rounded-xl bg-lime-400/15 px-3 py-2.5 ring-1 ring-lime-300/30">
                        <p class="text-[9px] font-bold uppercase tracking-wider text-lime-100/80">Mulai</p>
                        <p class="mt-0.5 text-sm font-extrabold leading-6 text-lime-200" x-text="loading ? '…' : (units.length ? formatIDR(minPrice) : '—')"></p>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-2 rounded-xl bg-emerald-950/30 px-3 py-2.5 text-[11px] leading-snug text-emerald-100/80 ring-1 ring-white/10">
                    <span class="text-base">💡</span>
                    <span>Harga transparan. Pilih tanggal di halaman checkout untuk melihat ketersediaan real-time.</span>
                </div>
                <a href="#unit-tersedia"
                   class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-extrabold text-emerald-900 transition hover:bg-lime-50">
                    Lihat Unit Tersedia
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                </a>
            </div>
        </div>
    </section>

    {{-- ================= KEUNGGULAN ================= --}}
    <section class="home-anim grid gap-3 sm:grid-cols-3" style="animation-delay: 100ms;">
        <div class="flex items-start gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-sm sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xl ring-1 ring-emerald-100">📅</span>
            <div>
                <p class="text-sm font-bold text-gray-800">Ketersediaan Real-time</p>
                <p class="mt-0.5 text-xs leading-relaxed text-gray-500">Slot unit dan paket dihitung otomatis sesuai tanggal &amp; jam kunjungan.</p>
            </div>
        </div>
        <div class="flex items-start gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-sm sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-lime-50 text-xl ring-1 ring-lime-100">🎫</span>
            <div>
                <p class="text-sm font-bold text-gray-800">E-Ticket QR</p>
                <p class="mt-0.5 text-xs leading-relaxed text-gray-500">Tiket dikirim ke WhatsApp dan dipindai saat check-in — tanpa antre.</p>
            </div>
        </div>
        <div class="flex items-start gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-sm sm:p-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-xl ring-1 ring-amber-100">🏦</span>
            <div>
                <p class="text-sm font-bold text-gray-800">Bayar Fleksibel</p>
                <p class="mt-0.5 text-xs leading-relaxed text-gray-500">Transfer manual dengan unggah bukti, atau pembayaran instan saat aktif.</p>
            </div>
        </div>
    </section>

    {{-- ================= UNIT ================= --}}
    <section id="unit-tersedia" class="scroll-mt-24">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-emerald-600">Pilihan Menginap</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-emerald-950 sm:text-3xl">Unit Tersedia</h2>
                <p class="mt-1 text-sm text-gray-500">Glamping, aula, dan alat wisata untuk pengalaman terbaik di Teduh.</p>
            </div>
            <a x-show="units.length > 0" x-cloak href="{{ route('checkout') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100">
                Cek ketersediaan
                <span aria-hidden="true">→</span>
            </a>
        </div>

        {{-- Filter tipe --}}
        <div class="mb-5 flex gap-1.5 overflow-x-auto pb-1">
            <template x-for="filter in typeFilters" :key="filter.value">
                <button type="button" @click="typeFilter = filter.value"
                        :class="typeFilter === filter.value ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-emerald-300 hover:text-emerald-700'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-bold transition">
                    <span x-text="filter.icon"></span>
                    <span x-text="filter.label"></span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-extrabold"
                          :class="typeFilter === filter.value ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                          x-text="loading ? '…' : countByType(filter.value)"></span>
                </button>
            </template>
        </div>

        {{-- Skeleton --}}
        <div x-show="loading" x-cloak class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            <template x-for="i in 6" :key="i">
                <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                    <div class="aspect-[16/10] animate-pulse bg-gray-100"></div>
                    <div class="space-y-3 p-5">
                        <div class="h-4 w-2/3 animate-pulse rounded bg-gray-100"></div>
                        <div class="h-3 w-1/3 animate-pulse rounded bg-gray-50"></div>
                        <div class="h-8 w-full animate-pulse rounded-lg bg-gray-100"></div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Error --}}
        <div x-show="!loading && error" x-cloak class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center">
            <p class="text-3xl">📡</p>
            <p class="mt-2 text-sm font-bold text-rose-900">Gagal memuat unit</p>
            <p class="mt-1 text-xs text-rose-700" x-text="error"></p>
            <button type="button" @click="load()" class="mt-4 rounded-xl bg-rose-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-800">Coba Lagi</button>
        </div>

        {{-- Cards --}}
        <div x-show="!loading && !error" x-cloak class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            <template x-for="(unit, index) in filteredUnits" :key="unit.id">
                <article class="home-fade group flex flex-col overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-xl hover:shadow-emerald-900/5"
                         :style="'animation-delay:' + (Math.min(index, 6) * 55) + 'ms'">
                    <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-emerald-100 via-emerald-50 to-amber-50">
                        <template x-if="unit.images?.length">
                            <img loading="lazy" :src="unit.images[0].url" :alt="unit.name"
                                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        </template>
                        <template x-if="!unit.images?.length">
                            <div class="flex h-full w-full items-center justify-center text-5xl opacity-80" x-text="typeEmoji(unit.type)"></div>
                        </template>
                        <div class="absolute inset-x-0 top-0 flex items-start justify-between gap-2 p-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-emerald-900 shadow-sm backdrop-blur">
                                <span x-text="typeEmoji(unit.type)"></span>
                                <span x-text="typeLabel(unit.type)"></span>
                            </span>
                            <span x-show="Number(unit.stock) <= 0" x-cloak class="rounded-full bg-rose-600 px-2.5 py-1 text-[10px] font-bold text-white shadow-sm">Stok habis</span>
                        </div>
                        <div class="absolute inset-x-0 bottom-0 flex items-center gap-2 bg-gradient-to-t from-emerald-950/70 to-transparent p-3 pt-8">
                            <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-semibold text-white ring-1 ring-white/20 backdrop-blur">
                                👥 <span x-text="unit.capacity"></span> orang
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="text-base font-bold leading-snug text-gray-900" x-text="unit.name"></h3>
                        <p x-show="unit.description" x-cloak class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="unit.description"></p>

                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-lg font-extrabold text-emerald-800" x-text="formatIDR(unit.price)"></span>
                            <span class="text-[11px] font-semibold text-gray-400" x-text="priceSuffix(unit.type)"></span>
                        </div>

                        <div class="mt-auto pt-4">
                            <a :href="'{{ route('checkout') }}?unit_id=' + encodeURIComponent(unit.id)"
                               class="flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-bold text-white transition group-hover:bg-emerald-900 hover:bg-emerald-950">
                                Reservasi Sekarang
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- Empty --}}
        <div x-show="!loading && !error && units.length === 0" x-cloak class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-6 py-14 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-3xl shadow-sm ring-1 ring-gray-100">🏕️</span>
            <p class="mt-3 text-sm font-bold text-gray-700">Katalog unit belum tersedia</p>
            <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-gray-500">Belum ada unit yang ditampilkan saat ini. Silakan hubungi pengelola atau coba lagi nanti.</p>
            <button type="button" @click="load()" class="mt-4 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">Muat Ulang</button>
        </div>

        <div x-show="!loading && !error && units.length > 0 && filteredUnits.length === 0" x-cloak class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-6 py-14 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-3xl shadow-sm ring-1 ring-gray-100">🏕️</span>
            <p class="mt-3 text-sm font-bold text-gray-700">Belum ada unit untuk kategori ini</p>
            <p class="mt-1 text-xs text-gray-500">Pilih kategori lain untuk melihat unit yang tersedia.</p>
            <button type="button" @click="typeFilter = 'all'" class="mt-4 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">Lihat Semua Unit</button>
        </div>
    </section>

    {{-- ================= CARA PESAN ================= --}}
    <section class="home-anim" style="animation-delay: 150ms;">
        <div class="mb-6 text-center">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-emerald-600">Mudah &amp; Cepat</p>
            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-emerald-950 sm:text-3xl">Cara Pesan</h2>
            <p class="mx-auto mt-1 max-w-xl text-sm text-gray-500">Tiga langkah sederhana, liburan Anda siap.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                <span class="absolute right-4 top-4 text-4xl font-black text-emerald-50">01</span>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl ring-1 ring-emerald-100">🗓️</span>
                <h3 class="mt-3 text-sm font-bold text-gray-800">Pilih tanggal &amp; unit</h3>
                <p class="mt-1 text-xs leading-relaxed text-gray-500">Tentukan tanggal kunjungan, tipe unit, dan paket yang tersedia.</p>
            </div>
            <div class="relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                <span class="absolute right-4 top-4 text-4xl font-black text-emerald-50">02</span>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-lime-50 text-xl ring-1 ring-lime-100">👤</span>
                <h3 class="mt-3 text-sm font-bold text-gray-800">Isi data pemesan</h3>
                <p class="mt-1 text-xs leading-relaxed text-gray-500">Nama dan nomor WhatsApp aktif untuk pengiriman e-ticket.</p>
            </div>
            <div class="relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                <span class="absolute right-4 top-4 text-4xl font-black text-emerald-50">03</span>
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-xl ring-1 ring-amber-100">💳</span>
                <h3 class="mt-3 text-sm font-bold text-gray-800">Bayar &amp; terima tiket</h3>
                <p class="mt-1 text-xs leading-relaxed text-gray-500">Transfer manual atau bayar instan, lalu tiket dikirim otomatis.</p>
            </div>
        </div>
    </section>

    {{-- ================= CTA ================= --}}
    <section class="home-anim relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-800 via-emerald-900 to-emerald-950 px-5 py-10 text-center text-white shadow-xl shadow-emerald-900/20 sm:px-8 sm:py-12">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-30"></div>
        <div class="pointer-events-none absolute -left-16 -top-16 h-56 w-56 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 -right-10 h-56 w-56 rounded-full bg-teal-300/10 blur-3xl"></div>
        <div class="relative mx-auto max-w-2xl">
            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-lime-300">Siap Berangkat?</p>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Mulai rencanakan liburan Anda hari ini.</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-emerald-100/85">Pilih unit favorit, isi data, dan selesaikan pembayaran dalam satu alur.</p>
            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('checkout') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-lime-400 px-6 py-3 text-sm font-extrabold text-emerald-950 shadow-lg shadow-lime-500/20 transition hover:bg-lime-300">
                    Mulai Reservasi
                </a>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', config('services.payment.whatsapp')) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-6 py-3 text-sm font-bold text-white backdrop-blur transition hover:bg-white/20">
                    💬 Hubungi Kami
                </a>
            </div>
        </div>
    </section>

</div>

<script>
function unitList() {
    return {
        units: [],
        loading: true,
        error: '',
        typeFilter: 'all',
        requestController: null,

        typeFilters: [
            { value: 'all', label: 'Semua', icon: '✨' },
            { value: 'glamping', label: 'Glamping', icon: '🏕️' },
            { value: 'aula', label: 'Aula', icon: '🏛️' },
            { value: 'alat_wisata', label: 'Alat Wisata', icon: '🥾' },
        ],

        async load() {
            this.requestController?.abort();
            const controller = new AbortController();
            this.requestController = controller;
            const timeoutId = setTimeout(() => controller.abort(), 10000);
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch('/api/units', {
                    headers: { 'Accept': 'application/json' },
                    signal: controller.signal,
                });
                if (!res.ok) throw new Error(`Server mengembalikan status ${res.status}.`);
                const json = await res.json();
                if (this.requestController !== controller) return;
                if (!Array.isArray(json.data)) throw new Error('Format katalog tidak valid.');
                this.units = json.data;
            } catch (error) {
                if (controller.signal.aborted && this.requestController !== controller) return;
                this.units = [];
                this.error = error.name === 'AbortError'
                    ? 'Permintaan katalog terlalu lama. Silakan coba lagi.'
                    : 'Katalog tidak dapat dimuat. Periksa koneksi lalu coba lagi.';
            } finally {
                clearTimeout(timeoutId);
                if (this.requestController === controller) {
                    this.requestController = null;
                    this.loading = false;
                }
            }
        },

        get filteredUnits() {
            if (this.typeFilter === 'all') return this.units;
            return this.units.filter(u => u.type === this.typeFilter);
        },

        get availableTypes() {
            return [...new Set(this.units.map(u => u.type))];
        },

        get minPrice() {
            if (!this.units.length) return 0;
            return Math.min(...this.units.map(u => Number(u.price) || 0));
        },

        countByType(type) {
            if (type === 'all') return this.units.length;
            return this.units.filter(u => u.type === type).length;
        },

        typeEmoji(type) {
            return { glamping: '🏕️', aula: '🏛️', alat_wisata: '🥾' }[type] ?? '📦';
        },

        typeLabel(type) {
            return { glamping: 'Glamping', aula: 'Aula', alat_wisata: 'Alat Wisata' }[type] ?? type;
        },

        priceSuffix(type) {
            return { glamping: '/ malam', aula: '/ paket', alat_wisata: '/ hari' }[type] ?? '';
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },
    };
}
</script>
@endsection
