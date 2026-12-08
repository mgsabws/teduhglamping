<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pesanan Online &amp; Antrean &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-teal-950 min-h-screen text-gray-100 antialiased">

<div x-data="pesananPage()" x-init="init()" class="min-h-screen flex flex-col">

    {{-- Top bar --}}
    <header class="bg-teal-900/60 border-b border-teal-800 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30 backdrop-blur">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('checkin.officer.index') }}" aria-label="Kembali ke scanner"
               class="shrink-0 w-9 h-9 rounded-xl bg-teal-900 border border-teal-800 flex items-center justify-center text-teal-300 hover:text-white transition">←</a>
            <div class="min-w-0">
                <h1 class="font-extrabold text-sm sm:text-base leading-tight truncate">Pesanan Online &amp; Antrean</h1>
                <p class="text-[10px] sm:text-[11px] text-teal-400 leading-tight" x-text="dateLabel"></p>
            </div>
        </div>
        <button type="button" @click="load()" :disabled="loading"
                class="shrink-0 rounded-xl border border-teal-700 px-3 py-1.5 text-[11px] font-bold text-teal-300 hover:bg-teal-900 transition disabled:opacity-50">
            <span x-text="loading ? 'Memuat…' : '↻ Muat Ulang'"></span>
        </button>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5 space-y-4">

        {{-- Ringkasan antrean --}}
        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="bg-amber-900/30 border border-amber-700/50 rounded-xl px-3 py-3 text-center">
                <p class="text-[10px] font-bold text-amber-400">MENUNGGU VERIFIKASI</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-amber-300" x-text="summary.menunggu_verifikasi"></p>
            </div>
            <div class="bg-teal-900/40 border border-teal-800 rounded-xl px-3 py-3 text-center">
                <p class="text-[10px] font-bold text-teal-400">SIAP CHECK-IN</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-teal-200" x-text="summary.siap_checkin"></p>
            </div>
            <div class="bg-green-900/30 border border-green-700/50 rounded-xl px-3 py-3 text-center">
                <p class="text-[10px] font-bold text-green-400">SUDAH MASUK</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-green-300" x-text="summary.sudah_masuk"></p>
            </div>
        </div>

        {{-- Pencarian --}}
        <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-teal-500">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            </span>
            <input type="text" x-model="query" placeholder="Cari nama / kode order / unit…"
                   class="w-full bg-teal-900/40 border border-teal-800 rounded-xl pl-9 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400 placeholder-teal-600">
        </div>

        {{-- Error --}}
        <div x-show="error" x-cloak class="bg-red-900/40 border border-red-700 rounded-xl px-4 py-3 text-sm text-red-200" x-text="error"></div>

        {{-- ===== Persiapan Harian (per tanggal) ===== --}}
        <section class="rounded-xl border border-teal-800 bg-teal-900/40 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-xs font-bold text-teal-200">📋 Persiapan Harian</h2>
                    <p class="truncate text-[10px] text-teal-500" x-text="'Unit terisi, produk yang disiapkan &amp; kedatangan — ' + prepDateLabel"></p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <template x-for="chip in [{ label: 'Hari Ini', off: 0 }, { label: 'Besok', off: 1 }, { label: 'Lusa', off: 2 }]" :key="chip.off">
                        <button type="button" @click="setPrepOffset(chip.off)"
                                class="rounded-lg border px-2.5 py-1 text-[10px] font-bold transition"
                                :class="prepDate === offsetDate(chip.off) ? 'border-teal-400 bg-teal-500/20 text-teal-200' : 'border-teal-800 text-teal-400 hover:border-teal-600'"
                                x-text="chip.label"></button>
                    </template>
                    <input type="date" x-model="prepDate" @change="loadPrep()" aria-label="Pilih tanggal persiapan"
                           class="rounded-lg border border-teal-800 bg-teal-950/60 px-2 py-1 text-[10px] text-teal-200 [color-scheme:dark]">
                </div>
            </div>

            <p x-show="prepError" x-cloak class="mb-2 text-[11px] text-red-300" x-text="prepError"></p>

            <div class="grid gap-3 lg:grid-cols-3">
                {{-- Unit terisi malam itu --}}
                <div class="rounded-xl border border-teal-800/70 bg-teal-950/40 p-3">
                    <p class="mb-2 text-[10px] font-bold text-teal-400">🏕️ Unit terisi malam itu</p>
                    <p x-show="prepData.units.length === 0" class="py-3 text-center text-[11px] text-teal-600">Tidak ada unit terisi pada tanggal ini.</p>
                    <ul class="space-y-1.5">
                        <template x-for="u in prepData.units" :key="u.name">
                            <li class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="min-w-0 truncate font-semibold text-teal-100" x-text="u.name"></span>
                                <span class="shrink-0 rounded-full bg-teal-500/15 px-2 py-0.5 font-bold tabular-nums text-teal-200" x-text="u.booked + '/' + u.stock"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Produk yang perlu disiapkan (agregat add-on) --}}
                <div class="rounded-xl border border-amber-800/50 bg-amber-950/20 p-3">
                    <p class="mb-2 text-[10px] font-bold text-amber-400">🍽️ Produk disiapkan (total add-on)</p>
                    <p x-show="prepData.addons.length === 0" class="py-3 text-center text-[11px] text-amber-600/70">Tidak ada add-on pada tanggal ini.</p>
                    <ul class="space-y-1.5">
                        <template x-for="a in prepData.addons" :key="a.name">
                            <li class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="min-w-0 truncate font-semibold text-amber-100" x-text="a.name"></span>
                                <span class="shrink-0 rounded-full bg-amber-500/15 px-2 py-0.5 font-bold tabular-nums text-amber-200" x-text="'×' + a.qty"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Kedatangan tanggal itu --}}
                <div class="rounded-xl border border-green-800/50 bg-green-950/20 p-3">
                    <p class="mb-2 text-[10px] font-bold text-green-400">🚶 Kedatangan tanggal ini</p>
                    <p x-show="prepData.arrivals.length === 0" class="py-3 text-center text-[11px] text-green-600/70">Tidak ada kedatangan pada tanggal ini.</p>
                    <ul class="max-h-56 space-y-2 overflow-y-auto overscroll-contain">
                        <template x-for="a in prepData.arrivals" :key="a.order_code">
                            <li class="text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="min-w-0 truncate font-semibold text-green-100" x-text="a.visitor_name ?? 'Tamu'"></span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold"
                                          :class="a.checked_in ? 'bg-green-500/15 text-green-300' : (a.status === 'pending' || a.status === 'waiting_verification' ? 'bg-amber-500/15 text-amber-300' : 'bg-teal-500/15 text-teal-200')"
                                          x-text="a.checked_in ? '✓ Masuk' : (a.status === 'pending' || a.status === 'waiting_verification' ? 'Verifikasi' : 'Siap')"></span>
                                </div>
                                <p class="truncate text-[10px] text-green-400/70" x-text="a.unit_name + ' · ' + a.duration"></p>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </section>

        {{-- Daftar per grup antrean --}}
        <template x-for="g in visibleGroups" :key="g.key">
            <section class="bg-teal-900/40 border border-teal-800 rounded-xl overflow-hidden">
                <div class="flex items-center justify-between px-4 py-2.5 border-b border-teal-800/70">
                    <h2 class="text-[11px] font-bold" :class="g.titleClass" x-text="g.title"></h2>
                    <span class="rounded-full bg-teal-800/60 px-2 py-0.5 text-[10px] font-bold tabular-nums text-teal-200" x-text="g.rows.length"></span>
                </div>
                <p x-show="g.rows.length === 0" class="px-4 py-6 text-center text-xs text-teal-500" x-text="g.empty"></p>
                <ul class="divide-y divide-teal-800/70">
                    <template x-for="row in g.rows" :key="row.order_code">
                        <li class="px-4 py-3 flex items-center gap-3">
                            <div class="w-14 shrink-0 text-center">
                                <p class="text-xs font-bold tabular-nums" x-text="row.check_in_date === date ? (row.check_in_time ?? '—') : formatDate(row.check_in_date)"></p>
                                <p class="text-[9px] text-teal-500" x-text="row.check_in_date === date ? 'HARI INI' : 'TANGGAL'"></p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold truncate" x-text="row.visitor_name ?? 'Tamu'"></p>
                                <p class="text-[11px] text-teal-400 truncate">
                                    <span x-text="row.order_code"></span> · <span x-text="row.unit_name"></span>
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold" :class="g.badgeClass" x-text="g.badge"></span>
                        </li>
                    </template>
                </ul>
            </section>
        </template>

        <p class="text-center text-[10px] text-teal-600 pb-2">Diperbarui otomatis tiap 30 detik · check-in hari ini &amp; mendatang · scan QR di halaman Scanner</p>
    </main>

    @include('checkin.partials.bottomnav')
    <div class="h-16 shrink-0"></div>
</div>

<script>
function pesananPage() {
    return {
        groups: { menunggu_verifikasi: [], siap_checkin: [], sudah_masuk: [] },
        summary: { menunggu_verifikasi: 0, siap_checkin: 0, sudah_masuk: 0, total: 0 },
        date: '',
        query: '',
        loading: true,
        error: '',
        dateLabel: '',
        timer: null,

        // Persiapan harian (per tanggal)
        prepDate: '',
        prepData: { units: [], addons: [], arrivals: [] },
        prepError: '',

        init() {
            this.dateLabel = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            this.prepDate = this.todayJakartaISO();
            this.load();
            this.loadPrep();
            this.timer = setInterval(() => {
                if (!document.hidden) {
                    this.load(false);
                    this.loadPrep();
                }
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

        get prepDateLabel() {
            if (!this.prepDate) return '';
            return new Date(this.prepDate + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
        },

        async loadPrep() {
            if (!this.prepDate) this.prepDate = this.todayJakartaISO();
            this.prepError = '';
            try {
                const res = await fetch('/api/checkin/prep?date=' + this.prepDate, { headers: { 'Accept': 'application/json' } });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.prepData = {
                        units: data.units || [],
                        addons: data.addons || [],
                        arrivals: data.arrivals || [],
                    };
                } else {
                    this.prepError = data.message || 'Gagal memuat data persiapan.';
                }
            } catch (e) {
                this.prepError = 'Koneksi gagal. Periksa jaringan petugas.';
            }
        },

        get visibleGroups() {
            const q = this.query.trim().toLowerCase();
            const defs = [
                { key: 'menunggu_verifikasi', title: '⏳ Menunggu Verifikasi Pembayaran', titleClass: 'text-amber-300', badge: 'VERIF', badgeClass: 'bg-amber-500/15 text-amber-300 border border-amber-500/40', empty: 'Antrean verifikasi kosong.' },
                { key: 'siap_checkin', title: '🎫 Siap Check-in (terverifikasi)', titleClass: 'text-teal-200', badge: 'SIAP', badgeClass: 'bg-teal-500/15 text-teal-200 border border-teal-500/40', empty: 'Belum ada yang siap check-in.' },
                { key: 'sudah_masuk', title: '✓ Sudah Masuk (ter-scan)', titleClass: 'text-green-300', badge: 'MASUK', badgeClass: 'bg-green-500/15 text-green-300 border border-green-500/40', empty: 'Belum ada tamu yang masuk.' },
            ];
            return defs.map((d) => ({
                ...d,
                rows: (this.groups[d.key] || []).filter((r) =>
                    !q || [r.order_code, r.visitor_name, r.unit_name].filter(Boolean).join(' ').toLowerCase().includes(q)
                ),
            }));
        },

        formatDate(iso) {
            if (!iso) return '—';
            return new Date(iso + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
        },

        async load(showLoading = true) {
            if (showLoading) this.loading = true;
            this.error = '';
            try {
                const res = await fetch('/api/checkin/orders', { headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (res.ok) {
                    this.groups = data.groups || this.groups;
                    this.summary = data.summary || this.summary;
                    this.date = data.date || this.date;
                } else {
                    this.error = data.message || 'Gagal memuat pesanan.';
                }
            } catch (e) {
                this.error = 'Koneksi gagal. Periksa jaringan petugas.';
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
</body>
</html>