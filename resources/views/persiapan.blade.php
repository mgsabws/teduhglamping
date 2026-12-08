<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Persiapan Harian &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-teal-950 min-h-screen text-gray-100 antialiased">
@php($backRoute = auth()->user()?->role === \App\Models\User::ROLE_CHECKIN ? route('checkin.officer.index') : route('pos.officer.index'))
@php($backLabel = auth()->user()?->role === \App\Models\User::ROLE_CHECKIN ? 'Scanner' : 'POS')

<div x-data="persiapanPage()" x-init="init()" class="min-h-screen flex flex-col">

    {{-- Top bar --}}
    <header class="bg-teal-900/60 border-b border-teal-800 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30 backdrop-blur">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ $backRoute }}" aria-label="Kembali ke {{ $backLabel }}"
               class="shrink-0 w-9 h-9 rounded-xl bg-teal-900 border border-teal-800 flex items-center justify-center text-teal-300 hover:text-white transition">←</a>
            <div class="min-w-0">
                <h1 class="font-extrabold text-sm sm:text-base leading-tight truncate">📋 Persiapan Harian</h1>
                <p class="text-[10px] sm:text-[11px] text-teal-400 leading-tight truncate">Unit sewa, bahan &amp; kedatangan per tanggal — guest datang, semuanya sudah siap</p>
            </div>
        </div>
        <button type="button" @click="loadPrep()"
                class="shrink-0 rounded-xl border border-teal-700 px-3 py-1.5 text-[11px] font-bold text-teal-300 hover:bg-teal-900 transition">
            ↻ Muat Ulang
        </button>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5 space-y-4">

        {{-- Pilih tanggal --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <template x-for="chip in [{ label: 'Hari Ini', off: 0 }, { label: 'Besok', off: 1 }, { label: 'Lusa', off: 2 }]" :key="chip.off">
                <button type="button" @click="setPrepOffset(chip.off)"
                        class="rounded-lg border px-3 py-1.5 text-[11px] font-bold transition"
                        :class="prepDate === offsetDate(chip.off) ? 'border-teal-400 bg-teal-500/20 text-teal-200' : 'border-teal-800 text-teal-400 hover:border-teal-600'"
                        x-text="chip.label"></button>
            </template>
            <input type="date" x-model="prepDate" @change="loadPrep()" aria-label="Pilih tanggal persiapan"
                   class="rounded-lg border border-teal-800 bg-teal-950/60 px-2.5 py-1.5 text-[11px] text-teal-200 [color-scheme:dark]">
            <span class="ml-auto text-[11px] font-semibold text-teal-300" x-text="prepDateLabel"></span>
        </div>

        <p x-show="prepError" x-cloak class="bg-red-900/40 border border-red-700 rounded-xl px-4 py-3 text-sm text-red-200" x-text="prepError"></p>

        <div class="grid gap-3 lg:grid-cols-2">

            {{-- Unit terisi malam itu --}}
            <section class="rounded-xl border border-teal-800 bg-teal-900/40 p-4">
                <p class="mb-2 text-[11px] font-bold text-teal-300">🏕️ Unit sewa terisi malam itu</p>
                <p x-show="prepData.units.length === 0" class="py-3 text-center text-[11px] text-teal-600">Tidak ada unit terisi pada tanggal ini — tidak ada yang perlu disiapkan.</p>
                <ul class="space-y-1.5">
                    <template x-for="u in prepData.units" :key="u.name">
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <span class="min-w-0 truncate font-semibold text-teal-100" x-text="u.name"></span>
                            <span class="shrink-0 rounded-full bg-teal-500/15 px-2.5 py-0.5 font-bold tabular-nums text-teal-200" x-text="u.booked + '/' + u.stock"></span>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Produk/bahan yang disiapkan --}}
            <section class="rounded-xl border border-amber-800/50 bg-amber-950/20 p-4">
                <p class="mb-2 text-[11px] font-bold text-amber-400">🍽️ Bahan &amp; produk disiapkan (total add-on)</p>
                <p x-show="prepData.addons.length === 0" class="py-3 text-center text-[11px] text-amber-600/70">Tidak ada add-on pada tanggal ini.</p>
                <ul class="space-y-1.5">
                    <template x-for="a in prepData.addons" :key="a.name">
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <span class="min-w-0 truncate font-semibold text-amber-100" x-text="a.name"></span>
                            <span class="shrink-0 rounded-full bg-amber-500/15 px-2.5 py-0.5 font-bold tabular-nums text-amber-200" x-text="'×' + a.qty"></span>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Menginap malam itu (rincian per reservasi) --}}
            <section class="rounded-xl border border-emerald-800/50 bg-emerald-950/20 p-4">
                <p class="mb-2 text-[11px] font-bold text-emerald-400">🌙 Menginap malam itu — unit siap untuk siapa</p>
                <p x-show="prepData.staying.length === 0" class="py-3 text-center text-[11px] text-emerald-600/70">Tidak ada unit terisi pada tanggal ini.</p>
                <ul class="max-h-72 space-y-2 overflow-y-auto overscroll-contain">
                    <template x-for="s in prepData.staying" :key="s.order_code">
                        <li class="text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0 truncate font-semibold text-emerald-100" x-text="(s.visitor_name ?? 'Tamu') + ' — ' + s.unit_name"></span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold"
                                      :class="s.checked_in ? 'bg-green-500/15 text-green-300' : 'bg-teal-500/15 text-teal-200'"
                                      x-text="s.checked_in ? '✓ Masuk' : 'Belum masuk'"></span>
                            </div>
                            <p class="text-[10px] text-emerald-400/80" x-text="(s.check_in_time ?? '') + ' · ' + s.duration"></p>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Kedatangan tanggal itu --}}
            <section class="rounded-xl border border-sky-800/50 bg-sky-950/20 p-4">
                <p class="mb-2 text-[11px] font-bold text-sky-400">🚶 Kedatangan &amp; check-in tanggal ini</p>
                <p x-show="prepData.arrivals.length === 0" class="py-3 text-center text-[11px] text-sky-600/70">Tidak ada kedatangan pada tanggal ini.</p>
                <ul class="max-h-72 space-y-2 overflow-y-auto overscroll-contain">
                    <template x-for="a in prepData.arrivals" :key="a.order_code">
                        <li class="text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0 truncate font-semibold text-sky-100" x-text="a.visitor_name ?? 'Tamu'"></span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold"
                                      :class="a.checked_in ? 'bg-green-500/15 text-green-300' : (a.status === 'pending' || a.status === 'waiting_verification' ? 'bg-amber-500/15 text-amber-300' : 'bg-teal-500/15 text-teal-200')"
                                      x-text="a.checked_in ? '✓ Masuk' : (a.status === 'pending' || a.status === 'waiting_verification' ? 'Verifikasi' : 'Siap')"></span>
                            </div>
                            <p class="text-[10px] text-sky-400/80" x-text="a.unit_name + ' · ' + a.duration + ' · ' + a.order_code"></p>
                        </li>
                    </template>
                </ul>
            </section>
        </div>

        <p class="pb-2 text-center text-[10px] text-teal-600">Diperbarui otomatis tiap 30 detik · verifikasi tiket saat guest datang lewat halaman Scanner · penjualan bahan sewa lewat POS</p>
    </main>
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
</body>
</html>