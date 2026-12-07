<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tamu Hari Ini &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-teal-950 min-h-screen text-gray-100 antialiased">

<div x-data="tamuPage()" x-init="init()" class="min-h-screen flex flex-col">

    {{-- Top bar --}}
    <header class="bg-teal-900/60 border-b border-teal-800 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30 backdrop-blur">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('checkin.officer.index') }}" aria-label="Kembali ke scanner"
               class="shrink-0 w-9 h-9 rounded-xl bg-teal-900 border border-teal-800 flex items-center justify-center text-teal-300 hover:text-white transition">←</a>
            <div class="min-w-0">
                <h1 class="font-extrabold text-sm sm:text-base leading-tight truncate">Tamu Hari Ini</h1>
                <p class="text-[10px] sm:text-[11px] text-teal-400 leading-tight" x-text="dateLabel"></p>
            </div>
        </div>
        <button type="button" @click="load()" :disabled="loading"
                class="shrink-0 rounded-xl border border-teal-700 px-3 py-1.5 text-[11px] font-bold text-teal-300 hover:bg-teal-900 transition disabled:opacity-50">
            <span x-text="loading ? 'Memuat…' : '↻ Muat Ulang'"></span>
        </button>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5 space-y-4">

        {{-- Ringkasan --}}
        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="bg-teal-900/40 border border-teal-800 rounded-xl px-3 py-3 text-center">
                <p class="text-[10px] font-bold text-teal-400">JADWAL HARI INI</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums" x-text="summary.total"></p>
            </div>
            <div class="bg-green-900/30 border border-green-700/50 rounded-xl px-3 py-3 text-center">
                <p class="text-[10px] font-bold text-green-400">SUDAH HADIR</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-green-300" x-text="summary.checked_in"></p>
            </div>
            <div class="bg-amber-900/30 border border-amber-700/50 rounded-xl px-3 py-3 text-center">
                <p class="text-[10px] font-bold text-amber-400">BELUM DATANG</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-amber-300" x-text="summary.pending"></p>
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

        {{-- Daftar --}}
        <div class="bg-teal-900/40 border border-teal-800 rounded-xl overflow-hidden">
            <ul class="divide-y divide-teal-800/70">
                <li x-show="!loading && filtered.length === 0" class="px-4 py-10 text-center text-sm text-teal-400">
                    <span x-text="query ? 'Tidak ada tamu yang cocok dengan pencarian.' : 'Tidak ada reservasi check-in hari ini.'"></span>
                </li>
                <template x-for="row in filtered" :key="row.order_code">
                    <li class="px-4 py-3 flex items-center gap-3">
                        <div class="w-14 shrink-0 text-center">
                            <p class="text-sm font-bold tabular-nums" x-text="row.check_in_time ?? '—'"></p>
                            <p class="text-[9px] text-teal-500">JAM</p>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold truncate" x-text="row.visitor_name ?? 'Tamu'"></p>
                            <p class="text-[11px] text-teal-400 truncate">
                                <span x-text="row.order_code"></span> · <span x-text="row.unit_name"></span>
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold"
                              :class="row.checked_in ? 'bg-green-500/15 text-green-300 border border-green-500/40' : 'bg-amber-500/15 text-amber-300 border border-amber-500/40'"
                              x-text="row.checked_in ? '✓ HADIR' : 'BELUM'"></span>
                    </li>
                </template>
            </ul>
        </div>

        <p class="text-center text-[10px] text-teal-600 pb-2">Diperbarui otomatis tiap 30 detik · hanya reservasi berstatus lunas/terkonfirmasi</p>
    </main>

    @include('checkin.partials.bottomnav')
    <div class="h-16 shrink-0"></div>
</div>

<script>
function tamuPage() {
    return {
        rows: [],
        summary: { total: 0, checked_in: 0, pending: 0 },
        query: '',
        loading: true,
        error: '',
        dateLabel: '',
        timer: null,

        init() {
            this.dateLabel = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            this.load();
            this.timer = setInterval(() => {
                if (!document.hidden) this.load(false);
            }, 30000);
        },

        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q) return this.rows;
            return this.rows.filter((r) =>
                [r.order_code, r.visitor_name, r.unit_name].filter(Boolean).join(' ').toLowerCase().includes(q)
            );
        },

        async load(showLoading = true) {
            if (showLoading) this.loading = true;
            this.error = '';
            try {
                const res = await fetch('/api/checkin/today-list', { headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (res.ok) {
                    this.rows = data.data || [];
                    this.summary = data.summary || this.summary;
                } else {
                    this.error = data.message || 'Gagal memuat daftar tamu.';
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