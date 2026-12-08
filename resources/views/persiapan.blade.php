@extends('layouts.app')

@section('title', 'Persiapan Harian — SIRESTEDUH')

@push('head')
    <style>
        /* Lembar cetak (tempel di dapur/ruang operasional): putih-hitam,
           navigasi & kontrol interaktif disembunyikan, kartu utuh per halaman. */
        @media print {
            body { background: #fff !important; }
            nav, footer, .no-print { display: none !important; }
            main { padding: 0 !important; }
            section { break-inside: avoid; border: 1px solid #9ca3af !important; background: #fff !important; }
            section :is(p, span, li, div, b, h1, h2) { color: #111827 !important; }
            main span[class*="rounded"] { border: 1px solid #9ca3af !important; background: transparent !important; }
            ul { list-style: none; margin: 0; padding: 0; }
            .max-h-72 { max-height: none !important; overflow: visible !important; }
        }
    </style>
@endpush

@section('content')
@php
    $backRoute = auth()->user()?->role === \App\Models\User::ROLE_CHECKIN ? route('checkin.officer.index') : route('pos.officer.index');
    $backLabel = auth()->user()?->role === \App\Models\User::ROLE_CHECKIN ? 'Scanner' : 'POS';
@endphp

<div x-data="persiapanPage()" x-init="init()" class="mx-auto max-w-5xl px-4 py-6 sm:py-8">

    {{-- Judul khusus cetak --}}
    <div class="hidden print:block mb-3">
        <h1 class="text-lg font-extrabold text-gray-900">📋 PERSIAPAN HARIAN — <span x-text="prepDateLabel"></span></h1>
        <p class="text-[10px] text-gray-600">BUMDes Wisata Teduh · SIRESTEDUH — unit sewa, bahan &amp; kedatangan harus siap sebelum tamu datang</p>
    </div>

    {{-- Hero: judul + aksi (gaya hero halaman aplikasi) --}}
    <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6 print:bg-white print:text-black print:shadow-none">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12] print:hidden"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur print:hidden">📋</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200 print:text-emerald-700">Kasir &amp; Petugas Check-in</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Persiapan Harian</h1>
                    <p class="mt-0.5 text-xs text-emerald-100/80 print:text-gray-600">Unit sewa, bahan &amp; kedatangan per tanggal — guest datang, semuanya sudah siap</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <a href="{{ $backRoute }}"
                   class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold ring-1 ring-white/15 backdrop-blur transition hover:bg-white/20">← {{ $backLabel }}</a>
                <button type="button" onclick="window.print()"
                        class="rounded-xl bg-white/10 px-3 py-2 text-xs font-bold ring-1 ring-white/15 backdrop-blur transition hover:bg-white/20" title="Cetak lembar persiapan">🖨 Cetak</button>
                <button type="button" @click="loadPrep()"
                        class="rounded-xl bg-lime-400 px-3 py-2 text-xs font-bold text-emerald-950 transition hover:bg-lime-300">↻ Muat Ulang</button>
            </div>
        </div>
    </section>

    {{-- Pilih tanggal (interaktif) --}}
    <div class="no-print mt-4 flex flex-wrap items-center gap-1.5">
        <button type="button" @click="shiftPrep(-1)" aria-label="Hari sebelumnya"
                class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-200 text-emerald-700 transition hover:bg-emerald-50 active:scale-95">&lsaquo;</button>
        <template x-for="chip in [{ label: 'Hari Ini', off: 0 }, { label: 'Besok', off: 1 }, { label: 'Lusa', off: 2 }]" :key="chip.off">
            <button type="button" @click="setPrepOffset(chip.off)"
                    class="rounded-xl border px-3 py-2 text-xs font-bold transition"
                    :class="prepDate === offsetDate(chip.off) ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'"
                    x-text="chip.label"></button>
        </template>
        <button type="button" @click="shiftPrep(1)" aria-label="Hari berikutnya"
                class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-200 text-emerald-700 transition hover:bg-emerald-50 active:scale-95">&rsaquo;</button>
        <input type="date" x-model="prepDate" @change="loadPrep()" aria-label="Pilih tanggal persiapan"
               class="rounded-xl border border-emerald-200 bg-white px-3 py-2 text-xs text-gray-700 outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/30 [color-scheme:light]">
        <span class="ml-auto text-xs font-semibold text-emerald-800" x-text="prepDateLabel"></span>
    </div>

    {{-- Ringkasan singkat (ikut tercetak) --}}
    <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
        <span class="rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-emerald-800">🏕️ Unit terisi: <b class="tabular-nums" x-text="prepSummary.units"></b></span>
        <span class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-amber-800">🍽️ Produk disiapkan: <b class="tabular-nums" x-text="prepSummary.products"></b> jenis</span>
        <span class="rounded-full border border-sky-300 bg-sky-50 px-3 py-1 text-sky-800">🚶 Kedatangan: <b class="tabular-nums" x-text="prepSummary.arrivals"></b> tamu</span>
    </div>

    <p x-show="prepError" x-cloak class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="prepError"></p>

    {{-- 4 kartu persiapan --}}
    <div class="mt-4 grid gap-3 sm:gap-4 lg:grid-cols-2">

        {{-- Unit terisi malam itu --}}
        <section class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="mb-3 text-xs font-bold text-emerald-700">🏕️ Unit sewa terisi malam itu</p>
            <p x-show="prepData.units.length === 0" class="py-4 text-center text-xs text-gray-400">Tidak ada unit terisi pada tanggal ini — tidak ada yang perlu disiapkan.</p>
            <ul class="space-y-2">
                <template x-for="u in prepData.units" :key="u.name">
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <span class="min-w-0 truncate font-semibold text-gray-700" x-text="u.name"></span>
                        <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold tabular-nums text-emerald-700" x-text="u.booked + '/' + u.stock"></span>
                    </li>
                </template>
            </ul>
        </section>

        {{-- Bahan & produk disiapkan --}}
        <section class="rounded-xl border border-amber-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="mb-3 text-xs font-bold text-amber-700">🍽️ Bahan &amp; produk disiapkan (total add-on)</p>
            <p x-show="prepData.addons.length === 0" class="py-4 text-center text-xs text-gray-400">Tidak ada add-on pada tanggal ini.</p>
            <ul class="space-y-2">
                <template x-for="a in prepData.addons" :key="a.name">
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <span class="min-w-0 truncate font-semibold text-gray-700" x-text="a.name"></span>
                        <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold tabular-nums text-amber-700" x-text="'×' + a.qty"></span>
                    </li>
                </template>
            </ul>
        </section>

        {{-- Menginap malam itu (rincian per reservasi) --}}
        <section class="rounded-xl border border-sky-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="mb-3 text-xs font-bold text-sky-700">🌙 Menginap malam itu — unit siap untuk siapa</p>
            <p x-show="prepData.staying.length === 0" class="py-4 text-center text-xs text-gray-400">Tidak ada unit terisi pada tanggal ini.</p>
            <ul class="max-h-72 space-y-2.5 overflow-y-auto overscroll-contain">
                <template x-for="s in prepData.staying" :key="s.order_code">
                    <li class="text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 truncate font-semibold text-gray-800" x-text="(s.visitor_name ?? 'Tamu') + ' — ' + s.unit_name"></span>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                  :class="s.checked_in ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                                  x-text="s.checked_in ? '✓ Masuk' : 'Belum masuk'"></span>
                        </div>
                        <p class="text-[11px] text-gray-500" x-text="(s.check_in_time ?? '') + ' · ' + s.duration"></p>
                        <p x-show="s.addons && s.addons.length" class="text-[11px] font-medium text-amber-700"
                           x-text="s.addons.map(function (a) { return a.name + ' ×' + a.qty; }).join(' · ')"></p>
                    </li>
                </template>
            </ul>
        </section>

        {{-- Kedatangan & check-in --}}
        <section class="rounded-xl border border-violet-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="mb-3 text-xs font-bold text-violet-700">🚶 Kedatangan &amp; check-in tanggal ini</p>
            <p x-show="prepData.arrivals.length === 0" class="py-4 text-center text-xs text-gray-400">Tidak ada kedatangan pada tanggal ini.</p>
            <ul class="max-h-72 space-y-2.5 overflow-y-auto overscroll-contain">
                <template x-for="a in prepData.arrivals" :key="a.order_code">
                    <li class="text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 truncate font-semibold text-gray-800" x-text="a.visitor_name ?? 'Tamu'"></span>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                  :class="a.checked_in ? 'bg-green-100 text-green-700' : (a.status === 'pending' || a.status === 'waiting_verification' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700')"
                                  x-text="a.checked_in ? '✓ Masuk' : (a.status === 'pending' || a.status === 'waiting_verification' ? 'Verifikasi' : 'Siap')"></span>
                        </div>
                        <p class="truncate text-[11px] text-gray-500" x-text="a.unit_name + ' · ' + a.duration + ' · ' + a.order_code"></p>
                    </li>
                </template>
            </ul>
        </section>
    </div>

    <p class="mt-4 pb-2 text-center text-[10px] text-gray-400 print:hidden">
        Diperbarui otomatis tiap 30 detik · verifikasi tiket saat guest datang lewat halaman Scanner · penjualan bahan sewa lewat POS
    </p>
</div>

<script>
    function persiapanPage() {
        return {
            prepDate: '',
            prepData: { units: [], addons: [], arrivals: [], staying: [] },
            prepError: '',
            timer: null,

            init() {
                this.prepDate = this.todayJakartaISO();
                this.loadPrep();
                this.timer = setInterval(() => {
                    if (!document.hidden) this.loadPrep();
                }, 30000);
            },

            todayJakartaISO() {
                return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
            },

            offsetDate(offset) {
                const d = new Date(this.todayJakartaISO() + 'T00:00:00');
                d.setDate(d.getDate() + offset);
                return d.toLocaleDateString('en-CA');
            },

            setPrepOffset(offset) {
                this.prepDate = this.offsetDate(offset);
                this.loadPrep();
            },

            shiftPrep(offset) {
                const d = new Date((this.prepDate || this.todayJakartaISO()) + 'T00:00:00');
                d.setDate(d.getDate() + offset);
                this.prepDate = d.toLocaleDateString('en-CA');
                this.loadPrep();
            },

            get prepSummary() {
                return {
                    units: this.prepData.units.reduce((s, u) => s + (u.booked || 0), 0),
                    products: this.prepData.addons.length,
                    arrivals: this.prepData.arrivals.length,
                };
            },

            get prepDateLabel() {
                if (!this.prepDate) return '';
                return new Date(this.prepDate + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            },

            async loadPrep() {
                if (!this.prepDate) this.prepDate = this.todayJakartaISO();
                this.prepError = '';
                try {
                    const res = await fetch('/api/prep?date=' + this.prepDate, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok) {
                        this.prepData = {
                            units: data.units || [],
                            addons: data.addons || [],
                            arrivals: data.arrivals || [],
                            staying: data.staying || [],
                        };
                    } else {
                        this.prepError = data.message || 'Gagal memuat data persiapan.';
                    }
                } catch (e) {
                    this.prepError = 'Koneksi gagal. Periksa jaringan.';
                }
            },
        };
    }
</script>
@endsection