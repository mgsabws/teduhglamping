<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Display Gerbang &mdash; SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-teal-950 min-h-screen text-white antialiased select-none">

<div x-data="displayPage()" x-init="init()" @click="requestFullscreen()" class="min-h-screen flex flex-col cursor-pointer">

    {{-- Jam & tanggal --}}
    <div class="pt-8 text-center">
        <p class="text-6xl sm:text-7xl font-extrabold tabular-nums tracking-tight" x-text="clock"></p>
        <p class="mt-1 text-sm sm:text-base text-teal-300 font-semibold" x-text="dateLabel"></p>
    </div>

    {{-- Angka besar --}}
    <div class="flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-5xl grid gap-4 sm:gap-6 sm:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-green-600 to-emerald-700 p-6 sm:p-8 text-center shadow-2xl">
                <p class="text-xs sm:text-sm font-bold text-green-100">CHECK-IN HARI INI</p>
                <p class="mt-2 text-6xl sm:text-7xl font-extrabold tabular-nums leading-none" x-text="stats.checked_in_today ?? 0"></p>
                <p class="mt-2 text-[11px] text-green-100/80">tamu sudah masuk gerbang</p>
            </div>
            <div class="rounded-2xl bg-teal-900/60 border border-teal-700 p-6 sm:p-8 text-center shadow-2xl">
                <p class="text-xs sm:text-sm font-bold text-teal-300">TIKET TERJUAL</p>
                <p class="mt-2 text-6xl sm:text-7xl font-extrabold tabular-nums leading-none text-teal-100" x-text="stats.tickets_sold_today ?? 0"></p>
                <p class="mt-2 text-[11px] text-teal-400">hari ini (POS + online)</p>
            </div>
            <div class="rounded-2xl bg-teal-900/60 border border-teal-700 p-6 sm:p-8 text-center shadow-2xl">
                <p class="text-xs sm:text-sm font-bold text-teal-300">OMZET HARI INI</p>
                <p class="mt-2 text-4xl sm:text-5xl font-extrabold tabular-nums leading-tight text-lime-300" x-text="formatIDR(stats.revenue_today ?? 0)"></p>
                <p class="mt-2 text-[11px] text-teal-400">POS + pembayaran terverifikasi</p>
            </div>
        </div>
    </div>

    {{-- Footer kecil --}}
    <div class="pb-6 text-center">
        <p class="text-[11px] text-teal-500">BUMDes Wisata Teduh · SIRESTEDUH — ketuk layar untuk fullscreen</p>
        <a href="{{ route('checkin.officer.index') }}" @click.stop
           class="inline-block mt-2 text-[11px] font-bold text-teal-400 hover:text-teal-200 transition">← Kembali ke Scanner</a>
    </div>
</div>

<script>
function displayPage() {
    return {
        stats: {},
        clock: '',
        dateLabel: '',
        timer: null,

        init() {
            this.tickClock();
            this.load();
            this.timer = setInterval(() => {
                this.tickClock();
                if (!document.hidden) this.load();
            }, 15000);
        },

        tickClock() {
            const now = new Date();
            this.clock = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
            this.dateLabel = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        async load() {
            try {
                const res = await fetch('/api/checkin/stats', { headers: { Accept: 'application/json' } });
                if (res.ok) this.stats = await res.json();
            } catch (e) {}
        },

        requestFullscreen() {
            const el = document.documentElement;
            if (!document.fullscreenElement && el.requestFullscreen) {
                el.requestFullscreen().catch(() => {});
            }
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },
    };
}
</script>
</body>
</html>