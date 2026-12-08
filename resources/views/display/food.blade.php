<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Display Makanan &amp; Minuman — SIRESTEDUH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-amber-950 min-h-screen text-white antialiased select-none">

<div class="min-h-screen flex flex-col cursor-pointer" onclick="if (document.documentElement.requestFullscreen && !document.fullscreenElement) document.documentElement.requestFullscreen().catch(() => {});">

    {{-- Jam --}}
    <div class="pt-8 text-center">
        <p id="clock" class="text-5xl sm:text-6xl font-extrabold tabular-nums tracking-tight">--:--</p>
        <p id="date-label" class="mt-1 text-sm sm:text-base text-amber-300 font-semibold"></p>
        <p class="mt-2 text-xs sm:text-sm text-amber-400/80">🍜 Display Kasir Makanan &amp; Minuman — antrean otomatis ter-update</p>
    </div>

    {{-- Angka besar: nomor antrean --}}
    <div class="flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-6xl grid gap-4 sm:gap-5 lg:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 p-6 sm:p-8 text-center shadow-2xl lg:col-span-1">
                <p class="text-xs sm:text-sm font-bold text-amber-100">NOMOR ANTREAN {{ auth()->user()->role === \App\Models\User::ROLE_KASIR_MAKANAN ? 'KASIR MAKANAN' : 'KASIR UTAMA' }}</p>
                <p id="queue-number" class="mt-2 text-7xl sm:text-8xl font-extrabold tabular-nums leading-none">0</p>
                <p class="mt-2 text-[11px] text-amber-100/80">transaksi diproses kasir ini hari ini — line terpisah per role, reset otomatis jam 00:00 WIB</p>
            </div>

            <div class="lg:col-span-2 grid gap-4 sm:gap-5 sm:grid-cols-3">
                <div class="rounded-2xl bg-amber-900/60 border border-amber-700 p-5 sm:p-6 text-center shadow-2xl">
                    <p class="text-[11px] sm:text-xs font-bold text-amber-300">PESANAN ONLINE HARI INI</p>
                    <p id="stat-online" class="mt-2 text-4xl sm:text-5xl font-extrabold tabular-nums leading-none text-lime-300">0</p>
                    <p class="mt-1 text-[10px] text-amber-400/80">menunggu verifikasi: <span id="stat-waiting" class="font-bold tabular-nums text-amber-200">0</span></p>
                </div>
                <div class="rounded-2xl bg-amber-900/60 border border-amber-700 p-5 sm:p-6 text-center shadow-2xl">
                    <p class="text-[11px] sm:text-xs font-bold text-amber-300">TRANSAKSI OFFLINE HARI INI</p>
                    <p id="stat-offline" class="mt-2 text-4xl sm:text-5xl font-extrabold tabular-nums leading-none text-teal-200">0</p>
                    <p class="mt-1 text-[10px] text-amber-400/80">semua POS (kasir &amp; gate)</p>
                </div>
                <div class="rounded-2xl bg-amber-900/60 border border-amber-700 p-5 sm:p-6 text-center shadow-2xl">
                    <p class="text-[11px] sm:text-xs font-bold text-amber-300">F&amp;B HARI INI (GLOBAL)</p>
                    <p id="stat-food" class="mt-2 text-4xl sm:text-5xl font-extrabold tabular-nums leading-none text-amber-200">0</p>
                    <p class="mt-1 text-[10px] text-amber-400/80">makanan &amp; minuman semua kasir (sewa/UMKM/souvenir/alat tidak dihitung)</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar antrean terbaru --}}
    <div class="px-4 pb-6">
        <div class="w-full max-w-6xl mx-auto rounded-2xl bg-amber-900/50 border border-amber-800 p-4 sm:p-5 shadow-2xl">
            <div class="flex items-center justify-between">
                <p class="text-xs sm:text-sm font-bold text-amber-200">🧾 Antrean {{ auth()->user()->role === \App\Models\User::ROLE_KASIR_MAKANAN ? 'Kasir Makanan' : 'Kasir Utama' }} Terbaru</p>
                <p id="updated" class="text-[10px] text-amber-400/70">memuat…</p>
            </div>
            <div id="queue-list" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <p class="col-span-full py-6 text-center text-sm text-amber-400/60">Belum ada transaksi F&amp;B hari ini.</p>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        function tickClock() {
            const now = new Date();
            document.getElementById('clock').textContent =
                String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
            document.getElementById('date-label').textContent =
                days[now.getDay()] + ', ' + now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
        }
        tickClock();
        setInterval(tickClock, 1000);

        const fmtRp = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        async function poll() {
            try {
                const res = await fetch('/api/display-makanan', { headers: { Accept: 'application/json' } });
                if (!res.ok) {
                    return;
                }

                const d = await res.json();

                document.getElementById('queue-number').textContent = d.queue_number;
                document.getElementById('stat-online').textContent = d.online_today;
                document.getElementById('stat-waiting').textContent = d.online_waiting;
                document.getElementById('stat-offline').textContent = d.offline_today;
                document.getElementById('stat-food').textContent = d.food_today;
                document.getElementById('updated').textContent = 'Diperbarui ' + d.generated_at + ' WIB · poll 5 dtk';

                const list = document.getElementById('queue-list');
                const items = (d.items || []).slice().reverse();

                if (items.length === 0) {
                    list.innerHTML = '<p class="col-span-full py-6 text-center text-sm text-amber-400/60">Belum ada transaksi F&amp;B hari ini.</p>';
                } else {
                    list.innerHTML = items.map((it) => {
                        return '<div class="rounded-xl bg-amber-950/60 border border-amber-800 p-3">'
                            + '<div class="flex items-center justify-between">'
                            + '<span class="rounded-full bg-amber-500 text-amber-950 px-2 py-0.5 text-[10px] font-extrabold tabular-nums">#' + it.seq + '</span>'
                            + '<span class="text-[10px] tabular-nums text-amber-300">' + esc(it.time) + '</span>'
                            + '</div>'
                            + '<p class="mt-1.5 text-[11px] font-semibold leading-snug text-amber-100">' + esc(it.products.join(', ')) + '</p>'
                            + '<div class="mt-1 flex items-center justify-between text-[10px] text-amber-400/80">'
                            + '<span class="truncate">' + esc(it.cashier ?? '—') + '</span>'
                            + '<span class="font-bold tabular-nums text-amber-200">' + fmtRp(it.total) + '</span>'
                            + '</div>'
                            + '</div>';
                    }).join('');
                }
            } catch (error) {
                // gagal poll → nilai terakhir tetap tampil
            }
        }

        poll();
        setInterval(poll, 5000);
    })();
</script>
</body>
</html>