@extends('layouts.admin')
@section('page-title', 'Dashboard')

@push('head')
<style>
    @keyframes dashFadeUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .dash-anim { opacity: 1; }
    .dash-anim.scroll-reveal-pending { opacity: 0; transform: translateY(12px); }
    .dash-anim.is-visible { animation: dashFadeUp .5s ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .dash-anim { animation: none; opacity: 1; transform: none; }
    }
</style>
@endpush

@section('content')

<div class="flex min-h-screen flex-col gap-4 overflow-x-hidden sm:gap-5">

    {{-- Hero --}}
    <section class="dash-anim relative shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6" style="animation-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="pointer-events-none absolute -right-20 -top-28 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 right-24 h-56 w-56 rounded-full bg-teal-300/10 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-lime-200 ring-1 ring-lime-300/30 backdrop-blur">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-lime-300 opacity-75"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-lime-300"></span>
                        </span>
                        Sistem aktif
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-emerald-50/90 ring-1 ring-white/10 backdrop-blur">
                        <x-icon name="calendar" class="w-3.5 h-3.5" /> {{ now()->translatedFormat('d F Y') }}
                    </span>
                </div>
                <h2 class="mt-3 text-xl font-extrabold tracking-tight sm:text-2xl lg:text-[1.7rem]">
                    Selamat datang, {{ explode(' ', auth()->user()->name)[0] }} 👋
                </h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-emerald-100/80">
                    Pantau performa BUMDes Wisata Teduh dalam 30 hari terakhir — reservasi, penjualan, dan pendapatan dalam satu tampilan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.verification') }}"
                   class="group inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2.5 text-xs font-bold ring-1 ring-white/15 backdrop-blur transition-all duration-200 hover:bg-white/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>Verifikasi</span>
                    @if($pendingVerification > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-950">{{ $pendingVerification }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.reservations.index') }}"
                   class="group inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2.5 text-xs font-bold ring-1 ring-white/15 backdrop-blur transition-all duration-200 hover:bg-white/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span>Reservasi</span>
                </a>
                <a href="{{ route('admin.keuangan.index') }}"
                   class="group inline-flex items-center gap-2 rounded-xl bg-lime-400 px-3.5 py-2.5 text-xs font-extrabold text-emerald-950 shadow-lg shadow-lime-500/20 transition-all duration-200 hover:bg-lime-300">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <span>Keuangan</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Stat cards --}}
    <section class="grid shrink-0 grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach($stats as $i => $s)
            <div class="dash-anim h-full" style="animation-delay: {{ 80 + ($i * 60) }}ms;">
                <div class="group relative h-full overflow-hidden rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-emerald-200 hover:shadow-lg hover:shadow-emerald-100/60">
                    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $s['bar'] }} opacity-80"></span>
                    <div class="flex items-start justify-between gap-2 sm:gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[10px] font-bold text-gray-500 sm:text-[11px]">{{ $s['label'] }}</p>
                            <p class="mt-1.5 text-2xl font-extrabold tabular-nums text-gray-900 sm:text-3xl">{{ number_format($s['value']) }}</p>
                            <p class="mt-1 truncate text-[10px] font-semibold sm:text-[11px] {{ $s['noteColor'] }}">{{ $s['note'] }}</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-lg ring-1 transition-transform duration-300 group-hover:scale-110 sm:h-12 sm:w-12 sm:text-xl {{ $s['gradient'] }} {{ $s['ring'] }}">{{ $s['icon'] }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </section>

    {{-- Ulasan tamu (strip ringkas — hanya tampil bila sudah ada ulasan) --}}
    @if($reviewStats->total > 0)
        <section data-scroll-reveal class="shrink-0 rounded-xl border border-amber-200/70 bg-gradient-to-r from-amber-50 to-orange-50/60 p-4 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-xl ring-1 ring-amber-200">⭐</span>
                    <div>
                        <p class="text-sm font-bold text-gray-800">Ulasan Tamu</p>
                        <p class="text-[11px] text-gray-500">
                            Rata-rata
                            <b class="text-amber-700">{{ number_format((float) $reviewStats->average, 1) }}</b>/5
                            dari <b>{{ number_format((int) $reviewStats->total) }}</b> ulasan
                            <span class="text-amber-500" aria-hidden="true">{{ str_repeat('★', (int) round((float) $reviewStats->average)) }}</span>
                        </p>
                    </div>
                </div>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach($latestReviews as $review)
                        <div class="rounded-lg border px-3 py-2 {{ $review->is_public ? 'border-amber-100 bg-white/80' : 'border-gray-200 bg-gray-50 opacity-70' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-[11px] font-semibold text-gray-700">{{ $review->reservation?->visitor?->name ?? 'Tamu' }}</span>
                                <span class="shrink-0 text-[11px] text-amber-500" title="{{ $review->rating }}/5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                            </div>
                            @if($review->comment)
                                <p class="mt-0.5 line-clamp-2 text-[10px] leading-snug text-gray-500">{{ $review->comment }}</p>
                            @endif
                            <div class="mt-0.5 flex items-center justify-between gap-2">
                                <p class="text-[9px] text-gray-400">{{ $review->created_at?->translatedFormat('d M Y') }} · {{ $review->reservation?->order_code }}</p>
                                <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}" class="shrink-0">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit"
                                            class="text-[9px] font-bold rounded px-1.5 py-0.5 transition {{ $review->is_public ? 'text-gray-500 hover:bg-gray-100' : 'text-emerald-700 hover:bg-emerald-50' }}"
                                            title="{{ $review->is_public ? 'Sembunyikan dari beranda' : 'Tayangkan ke beranda' }}">
                                        {{ $review->is_public ? '🙈 Sembunyi' : '👁 Tayang' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Target Pendapatan Bulan Ini --}}
    <section data-scroll-reveal class="shrink-0 rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm" x-data="targetCard()" style="animation-delay: 100ms;">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-lime-100 to-emerald-50 text-xl ring-1 ring-lime-200">🎯</span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-800">Target Pendapatan — {{ \Illuminate\Support\Carbon::now('Asia/Jakarta')->translatedFormat('F Y') }}</p>
                    <p class="text-[11px] text-gray-500">
                        Realisasi: <b class="tabular-nums text-emerald-700">Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</b>
                        <span class="text-gray-400">(online terverifikasi + POS bulan ini)</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <template x-if="!editing">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] text-gray-500" x-show="target > 0">
                            Target: <b class="tabular-nums text-gray-800" x-text="formatRp(target)"></b>
                        </span>
                        <button type="button" @click="editing = true"
                                class="rounded-lg border border-gray-200 px-3 py-1.5 text-[11px] font-semibold text-gray-600 hover:border-emerald-300 hover:text-emerald-700 transition">
                            <span x-text="target > 0 ? 'Ubah Target' : 'Tetapkan Target'"></span>
                        </button>
                    </div>
                </template>
                <template x-if="editing">
                    <div class="flex items-center gap-2">
                        <input type="number" min="0" step="100000" x-model.number="input" placeholder="Rp / bulan"
                               class="w-36 rounded-lg border border-gray-200 px-3 py-1.5 text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <button type="button" @click="save()" :disabled="saving"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700 disabled:opacity-50 transition">
                            <span x-text="saving ? '…' : 'Simpan'"></span>
                        </button>
                        <button type="button" @click="editing = false; error = ''"
                                class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-[11px] text-gray-500 hover:bg-gray-50 transition">Batal</button>
                    </div>
                </template>
            </div>
        </div>

        <template x-if="target > 0">
            <div class="mt-3">
                <div class="flex items-center justify-between text-[11px] font-semibold">
                    <span class="text-gray-600">Progres: <span class="tabular-nums" x-text="progress + '%'"></span></span>
                    <span class="tabular-nums" :class="progress >= 100 ? 'text-emerald-600' : 'text-gray-500'"
                          x-text="progress >= 100 ? '🎉 Target tercapai!' : 'Kurang ' + formatRp(Math.max(0, target - realized))"></span>
                </div>
                <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-gray-100">
                    <div class="h-full rounded-full transition-all duration-700"
                         :class="progress >= 100 ? 'bg-gradient-to-r from-emerald-500 to-lime-400' : 'bg-gradient-to-r from-emerald-400 to-teal-400'"
                         :style="`width: ${progress}%`"></div>
                </div>
            </div>
        </template>

        <p x-show="error" x-cloak class="mt-2 text-[11px] font-semibold text-red-600" x-text="error"></p>
    </section>

    {{-- Tracker kamar glamping — ringkasan real-time (detail di halaman Okupansi) --}}
    <section data-scroll-reveal class="shrink-0 rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm" style="animation-delay: 140ms;">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-rose-50 to-emerald-50 text-xl ring-1 ring-gray-200">🛏️</span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-800">Tracker Kamar Glamping — Real-time</p>
                    <p class="text-[11px] text-gray-500">
                        <span class="font-bold text-rose-600">🔴 {{ $tracker['summary']['occupied'] }} menginap</span> ·
                        <span class="font-bold text-amber-600">🟡 {{ $tracker['summary']['booked'] }} dipesan hari ini</span> ·
                        <span class="font-bold text-emerald-600">🟢 {{ $tracker['summary']['free'] }} bebas</span>
                        <span class="text-gray-400">(diperbarui {{ $tracker['generated_at'] }} WIB)</span>
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.occupancy') }}"
               class="rounded-lg border border-gray-200 px-3 py-1.5 text-[11px] font-semibold text-gray-600 transition hover:border-emerald-300 hover:text-emerald-700">
                Buka tracker &amp; kalender →
            </a>
        </div>
    </section>

    {{-- CMS konten — pintu kelola artikel & galeri dari dasbor --}}
    <section data-scroll-reveal class="shrink-0 rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm" style="animation-delay: 180ms;">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-50 to-teal-50 text-xl ring-1 ring-gray-200">🌿</span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-800">CMS Konten — Artikel &amp; Galeri</p>
                    <p class="text-[11px] text-gray-500">
                        <span class="font-bold tabular-nums text-emerald-700">{{ $cmsStats['published'] }} terbit</span> ·
                        <span class="tabular-nums text-gray-600">{{ $cmsStats['articles'] }} artikel</span> ·
                        <span class="tabular-nums text-gray-600">{{ $cmsStats['gallery'] }} foto galeri</span>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cms.articles.index') }}"
                   class="rounded-lg bg-emerald-700 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-emerald-800">✍️ Tulis artikel</a>
                <a href="{{ route('cms.gallery.index') }}"
                   class="rounded-lg border border-gray-200 px-3 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-emerald-300 hover:text-emerald-700">🖼️ Galeri</a>
                <a href="{{ route('cms.dashboard') }}"
                   class="rounded-lg border border-gray-200 px-3 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-emerald-300 hover:text-emerald-700">Dasbor CMS</a>
            </div>
        </div>
    </section>

    {{-- Tren Okupansi 6 Bulan --}}
    <section data-scroll-reveal class="rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Tren Okupansi 6 Bulan</h2>
                <p class="text-[10px] text-gray-400">Rata-rata okupansi glamping + aula per bulan · angka presisi harian di menu Okupansi</p>
            </div>
        </div>
        <div class="mt-3 h-40 sm:h-48">
            <canvas id="occupancyTrendChart"></canvas>
        </div>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') return;
            const el = document.getElementById('occupancyTrendChart');
            if (!el) return;
            const data = @json($occupancyTrend);
            new Chart(el, {
                type: 'bar',
                data: {
                    labels: data.map(function (d) { return d.label; }),
                    datasets: [{
                        label: 'Okupansi (%)',
                        data: data.map(function (d) { return d.value; }),
                        backgroundColor: 'rgba(16, 185, 129, 0.55)',
                        borderColor: 'rgb(5, 150, 105)',
                        borderWidth: 1,
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + '%'; } } },
                    },
                },
            });
        });
    </script>

    {{-- Analytics + revenue --}}
    <div class="grid min-h-0 flex-1 grid-cols-1 gap-4 xl:grid-cols-3">

        {{-- Chart card --}}
        <div class="dash-anim flex min-h-0 flex-col overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md xl:col-span-2" style="animation-delay: 320ms;">
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3.5 sm:px-5">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-100 to-emerald-50 ring-1 ring-sky-100"><x-icon name="chart-bar" class="w-5 h-5 text-sky-600" /></span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-gray-800 sm:text-base">Tren Analitik</h2>
                        <p class="truncate text-[11px] text-gray-500">Pengunjung, penjualan &amp; pendapatan · 30 hari terakhir</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2 py-1 text-sky-700 ring-1 ring-sky-100"><span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>Pengunjung</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-1 text-emerald-700 ring-1 ring-emerald-100"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Penjualan</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2 py-1 text-amber-700 ring-1 ring-amber-100"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Online</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-fuchsia-50 px-2 py-1 text-fuchsia-700 ring-1 ring-fuchsia-100"><span class="h-1.5 w-1.5 rounded-full bg-fuchsia-500"></span>Offline</span>
                </div>
            </div>

            <div class="grid shrink-0 grid-cols-2 gap-2 px-4 pt-3 sm:grid-cols-4 sm:gap-2.5 sm:px-5">
                <div class="rounded-xl border border-gray-100 bg-gradient-to-br from-gray-50 to-white p-2.5">
                    <p class="flex items-center gap-1.5 text-[10px] font-bold text-gray-500"><span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>Pengunjung</p>
                    <p id="tot-visitors" class="mt-1 text-lg font-extrabold tabular-nums text-gray-900">0</p>
                    <p class="mt-0.5 text-[9px] font-semibold text-violet-500">walk-in: <span id="tot-walkin" class="tabular-nums">0</span></p>
                </div>
                <div class="rounded-xl border border-gray-100 bg-gradient-to-br from-gray-50 to-white p-2.5">
                    <p class="flex items-center gap-1.5 text-[10px] font-bold text-gray-500"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Penjualan</p>
                    <p id="tot-sales" class="mt-1 text-lg font-extrabold tabular-nums text-gray-900">0</p>
                </div>
                <div class="rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-2.5">
                    <p class="flex items-center gap-1.5 text-[10px] font-bold text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Online</p>
                    <p id="tot-online" class="mt-1 truncate text-sm font-extrabold tabular-nums text-amber-800" title="Rp 0">Rp 0</p>
                </div>
                <div class="rounded-xl border border-fuchsia-100 bg-gradient-to-br from-fuchsia-50 to-white p-2.5">
                    <p class="flex items-center gap-1.5 text-[10px] font-bold text-fuchsia-700"><span class="h-1.5 w-1.5 rounded-full bg-fuchsia-500"></span>Offline</p>
                    <p id="tot-offline" class="mt-1 truncate text-sm font-extrabold tabular-nums text-fuchsia-800" title="Rp 0">Rp 0</p>
                </div>
            </div>

            <div class="relative mt-2 min-h-[260px] flex-1 px-1 pb-2 sm:min-h-[300px] sm:px-2 xl:min-h-0">
                <canvas id="analyticsChart" class="absolute inset-0 h-full w-full"></canvas>
            </div>
        </div>

        {{-- Revenue card --}}
        <div class="dash-anim flex min-h-0 flex-col overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md" style="animation-delay: 400ms;">
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-gray-100 px-4 py-3.5 sm:px-5">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-lime-50 ring-1 ring-emerald-100"><x-icon name="banknotes" class="w-5 h-5 text-emerald-600" /></span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-gray-800 sm:text-base">Rincian Pendapatan</h2>
                        <p class="truncate text-[11px] text-gray-500">Online &amp; offline per kasir · 30 hari</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>Live
                </span>
            </div>

            <div class="flex min-h-0 flex-1 flex-col gap-3 p-4 sm:p-5">
                {{-- Total revenue --}}
                <div class="relative shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-emerald-600 via-emerald-700 to-teal-800 p-4 text-white shadow-md shadow-emerald-700/20">
                    <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-lime-300/20 blur-2xl"></div>
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-200/60 to-transparent"></div>
                    <div class="relative">
                        <p class="text-[10px] font-bold text-emerald-100/90">Total Pendapatan · 30 Hari</p>
                        <p id="tot-all-revenue" class="mt-1 truncate text-2xl font-extrabold tabular-nums" title="Rp 0">Rp 0</p>

                        <div class="mt-3 flex h-2 overflow-hidden rounded-full bg-white/20">
                            <div id="rev-share-online" class="h-full bg-amber-300 transition-all duration-500" style="width: 0%"></div>
                            <div id="rev-share-offline" class="h-full bg-fuchsia-300 transition-all duration-500" style="width: 0%"></div>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between gap-2 text-[10px] font-semibold text-emerald-50/90">
                            <span class="inline-flex min-w-0 items-center gap-1.5"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-300"></span><span class="shrink-0">Online</span><span id="rev-online-total" class="truncate tabular-nums" title="Rp 0">Rp 0</span></span>
                            <span class="inline-flex min-w-0 items-center gap-1.5"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-fuchsia-300"></span><span class="shrink-0">Offline</span><span id="rev-offline-total" class="truncate tabular-nums" title="Rp 0">Rp 0</span></span>
                        </div>
                    </div>
                </div>

                {{-- Offline methods --}}
                <div class="grid shrink-0 grid-cols-3 gap-2">
                    @foreach($offlineMethods as $method)
                        <div class="min-w-0 rounded-xl border border-gray-100 bg-gray-50/60 p-2.5">
                            <div class="flex items-center justify-between gap-1">
                                <p class="truncate text-[10px] font-bold {{ $method['text'] }}"><span class="mr-0.5">{{ $method['icon'] }}</span>{{ $method['label'] }}</p>
                                <span class="shrink-0 text-[9px] font-semibold text-gray-400"><span id="rev-offline-{{ $method['key'] }}-count">0</span> trx</span>
                            </div>
                            <p id="rev-offline-{{ $method['key'] }}" class="mt-1 truncate text-xs font-extrabold tabular-nums text-gray-800" title="Rp 0">Rp 0</p>
                            <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-gray-200/70">
                                <div id="rev-offline-{{ $method['key'] }}-bar" class="h-full rounded-full transition-all duration-500 {{ $method['bar'] }}" style="width: 0%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Cashier leaderboard --}}
                <div class="flex min-h-0 flex-1 flex-col">
                    <div class="flex shrink-0 items-center justify-between gap-2 pb-1.5">
                        <p class="text-[10px] font-bold text-gray-400">Pendapatan per Kasir</p>
                        <span class="text-[10px] font-medium text-gray-400">30 hari</span>
                    </div>
                    <div tabindex="0" role="region" aria-label="Tabel pendapatan per kasir" class="min-h-0 flex-1 overflow-x-auto overflow-y-auto rounded-xl border border-gray-100">
                        <table class="w-full text-left text-xs">
                            <thead class="sticky top-0 z-10 bg-white/95 text-xs font-semibold text-gray-500 backdrop-blur">
                                <tr>
                                    <th class="px-3 py-2 font-semibold">#</th>
                                    <th class="px-2 py-2 font-semibold">Kasir</th>
                                    <th class="px-2 py-2 text-right font-semibold">Trx</th>
                                    <th class="px-3 py-2 text-right font-semibold">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody id="cashier-revenue-body" class="divide-y divide-gray-50">
                                <tr><td colspan="4" class="px-3 py-3 text-gray-400">Memuat...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
// Kartu target pendapatan bulanan (dashboard admin).
function targetCard() {
    return {
        target: @json($monthlyTarget),
        realized: @json($monthlyRevenue),
        progress: @json($targetProgress),
        editing: false,
        saving: false,
        input: null,
        error: '',

        formatRp(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        async save() {
            this.saving = true;
            this.error = '';
            try {
                const res = await fetch('/admin/target', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ target: this.input || 0 }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    // Reload agar progres & realisasi server-side ikut segar.
                    window.location.reload();
                } else {
                    this.error = data.message || 'Gagal menyimpan target.';
                    this.saving = false;
                }
            } catch (e) {
                this.error = 'Koneksi bermasalah — coba lagi.';
                this.saving = false;
            }
        },
    };
}
</script>
<script>
(function () {
    let chart = null;

    const revealTargets = document.querySelectorAll('.dash-anim');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reduceMotion && 'IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                entry.target.classList.remove('scroll-reveal-pending');
                entry.target.classList.add('is-visible');
                entry.target.addEventListener('animationend', () => {
                    entry.target.classList.remove('is-visible');
                }, { once: true });
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

        revealTargets.forEach((target) => {
            target.classList.add('scroll-reveal-pending');
            revealObserver.observe(target);
        });
    }

    const fmtFull = (v) => 'Rp ' + Math.round(v || 0).toLocaleString('id-ID');
    const fmtShort = (v) => {
        const n = Math.round(v || 0);
        const abs = Math.abs(n);
        if (abs >= 1000000000) return 'Rp ' + (n / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
        if (abs >= 1000000) return 'Rp ' + (n / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' Jt';
        if (abs >= 1000) return 'Rp ' + (n / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' rb';
        return 'Rp ' + n.toLocaleString('id-ID');
    };
    const escapeHtml = (value) => String(value ?? '-').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));
    const isMobile = () => window.innerWidth < 640;

    function setMoneyText(id, value) {
        const el = document.getElementById(id);
        if (!el) return;
        const full = fmtFull(value);
        el.textContent = full;
        el.title = full;
    }

    function setBarWidth(id, percent) {
        const el = document.getElementById(id);
        if (el) el.style.width = Math.max(0, Math.min(100, percent)) + '%';
    }

    function areaGradient(ctx, chartArea, rgb) {
        const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
        gradient.addColorStop(0, 'rgba(' + rgb + ',0.22)');
        gradient.addColorStop(0.65, 'rgba(' + rgb + ',0.05)');
        gradient.addColorStop(1, 'rgba(' + rgb + ',0)');
        return gradient;
    }

    function fillColor(rgb) {
        return (context) => {
            const { ctx, chartArea } = context.chart;
            if (!chartArea) return 'rgba(' + rgb + ',0.08)';
            return areaGradient(ctx, chartArea, rgb);
        };
    }

    async function fetchAnalytics() {
        const res = await fetch('/api/admin/dashboard-analytics', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('fetch failed');
        return await res.json();
    }

    async function updateDashboardDOM(data, initChart = true) {
        if (!data || !data.labels) return;

        const visitors = data.totals?.visitors ?? 0;
        const sales = data.totals?.sales ?? 0;
        const online = data.totals?.online_revenue ?? 0;
        const offline = data.totals?.offline_revenue ?? 0;
        const total = data.totals?.total_revenue ?? (online + offline);

        document.getElementById('tot-visitors').textContent = Number(visitors).toLocaleString('id-ID');
        const walkinEl = document.getElementById('tot-walkin');
        if (walkinEl) walkinEl.textContent = Number(data.totals?.walkin ?? 0).toLocaleString('id-ID');
        document.getElementById('tot-sales').textContent = Number(sales).toLocaleString('id-ID');
        setMoneyText('tot-online', online);
        setMoneyText('tot-offline', offline);
        setMoneyText('tot-all-revenue', total);
        setMoneyText('rev-online-total', online);
        setMoneyText('rev-offline-total', offline);

        const onlineShare = total > 0 ? Math.round((online / total) * 100) : 0;
        setBarWidth('rev-share-online', onlineShare);
        setBarWidth('rev-share-offline', total > 0 ? 100 - onlineShare : 0);

        const methods = Array.isArray(data.offline_by_method) ? data.offline_by_method : [];
        const byMethod = Object.fromEntries(methods.map((m) => [m.method, m]));
        const maxMethodAmount = Math.max(1, ...methods.map((m) => Number(m.total_amount ?? 0)));

        ['cash', 'qris', 'transfer'].forEach((key) => {
            const row = byMethod[key] || { total_amount: 0, transactions: 0 };
            setMoneyText(`rev-offline-${key}`, row.total_amount ?? 0);
            const count = document.getElementById(`rev-offline-${key}-count`);
            if (count) count.textContent = Number(row.transactions ?? 0).toLocaleString('id-ID');
            setBarWidth(`rev-offline-${key}-bar`, (Number(row.total_amount ?? 0) / maxMethodAmount) * 100);
        });

        const cashierBody = document.getElementById('cashier-revenue-body');
        const cashiers = Array.isArray(data.offline_by_cashier) ? data.offline_by_cashier : [];
        if (!cashiers.length) {
            cashierBody.innerHTML = '<tr><td colspan="4" class="px-3 py-3 text-gray-400">Belum ada transaksi offline pada periode ini.</td></tr>';
        } else {
            cashierBody.innerHTML = cashiers.map((c, i) => {
                const rank = i + 1;
                const rankClass = rank === 1
                    ? 'bg-amber-100 text-amber-800 ring-amber-200'
                    : rank === 2
                        ? 'bg-slate-100 text-slate-600 ring-slate-200'
                        : rank === 3
                            ? 'bg-orange-100 text-orange-700 ring-orange-200'
                            : 'bg-gray-50 text-gray-400 ring-gray-100';
                const role = escapeHtml(c.role ?? '');
                const amt = fmtFull(c.total_amount ?? 0);

                return `<tr class="transition-colors hover:bg-emerald-50/40">
                    <td class="px-3 py-2"><span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-extrabold ring-1 ${rankClass}">${rank}</span></td>
                    <td class="px-2 py-2"><p class="font-semibold text-gray-800 break-words">${escapeHtml(c.name)}</p>${role ? `<p class="text-[10px] text-gray-400">${role}</p>` : ''}</td>
                    <td class="px-2 py-2 text-right font-semibold tabular-nums text-gray-500">${Number(c.transactions ?? 0).toLocaleString('id-ID')}</td>
                    <td class="px-3 py-2 text-right font-bold tabular-nums text-fuchsia-700 whitespace-nowrap" title="${amt}">${amt}</td>
                </tr>`;
            }).join('');
        }

        const ctxEl = document.getElementById('analyticsChart');
        if (!ctxEl) return;

        if (!chart && initChart) {
            const ctx = ctxEl.getContext('2d');
            chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Tamu Online', data: data.visitors, yAxisID: 'yCount',
                            borderColor: '#0ea5e9', backgroundColor: fillColor('14,165,233'),
                            borderWidth: 2, tension: 0.4, fill: true, pointRadius: 0, pointHoverRadius: 4, pointHoverBorderWidth: 2,
                        },
                        {
                            label: 'Walk-in', data: data.walkin ?? [], yAxisID: 'yCount',
                            borderColor: '#8b5cf6', backgroundColor: fillColor('139,92,246'),
                            borderWidth: 2, tension: 0.4, fill: true, pointRadius: 0, pointHoverRadius: 4, pointHoverBorderWidth: 2,
                        },
                        {
                            label: 'Penjualan', data: data.sales, yAxisID: 'yCount',
                            borderColor: '#10b981', backgroundColor: fillColor('16,185,129'),
                            borderWidth: 2, tension: 0.4, fill: true, pointRadius: 0, pointHoverRadius: 4, pointHoverBorderWidth: 2,
                        },
                        {
                            label: 'Online', data: data.online_revenue, yAxisID: 'yMoney',
                            borderColor: '#f59e0b', backgroundColor: fillColor('245,158,11'),
                            borderWidth: 2, tension: 0.4, fill: true, pointRadius: 0, pointHoverRadius: 4, pointHoverBorderWidth: 2,
                        },
                        {
                            label: 'Offline', data: data.offline_revenue, yAxisID: 'yMoney',
                            borderColor: '#d946ef', backgroundColor: fillColor('217,70,239'),
                            borderWidth: 2, tension: 0.4, fill: true, pointRadius: 0, pointHoverRadius: 4, pointHoverBorderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 0 },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#f8fafc',
                            bodyColor: '#e2e8f0',
                            padding: 10,
                            cornerRadius: 8,
                            displayColors: true,
                            boxPadding: 4,
                            callbacks: {
                                label: (item) => {
                                    const isMoney = item.dataset.label === 'Online' || item.dataset.label === 'Offline';
                                    const value = isMoney
                                        ? fmtFull(item.parsed.y)
                                        : Number(item.parsed.y).toLocaleString('id-ID');
                                    return ` ${item.dataset.label}: ${value}`;
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            ticks: { color: '#94a3b8', font: { size: 9 }, maxRotation: 0, autoSkip: true, maxTicksLimit: isMobile() ? 4 : 7, padding: 4 },
                            grid: { color: 'rgba(15,23,42,0.04)' },
                            border: { display: false },
                        },
                        yCount: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            title: { display: true, text: 'Jumlah', color: '#94a3b8', font: { size: 9 } },
                            ticks: { color: '#94a3b8', font: { size: 9 }, maxTicksLimit: isMobile() ? 4 : 6, padding: 4 },
                            grid: { color: 'rgba(15,23,42,0.04)' },
                            border: { display: false },
                        },
                        yMoney: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            title: { display: true, text: 'Rupiah', color: '#94a3b8', font: { size: 9 } },
                            grid: { drawOnChartArea: false },
                            border: { display: false },
                            ticks: {
                                color: '#94a3b8',
                                font: { size: 9 },
                                maxTicksLimit: isMobile() ? 4 : 6,
                                padding: 4,
                                callback: (v) => (isMobile() ? fmtShort(v) : fmtFull(v)),
                            },
                        },
                    },
                },
            });
        } else if (chart) {
            chart.data.labels = data.labels;
            chart.data.datasets[0].data = data.visitors;
            chart.data.datasets[1].data = data.walkin ?? [];
            chart.data.datasets[2].data = data.sales;
            chart.data.datasets[3].data = data.online_revenue;
            chart.data.datasets[4].data = data.offline_revenue;
            chart.update('none');
        }
    }

    (async function () {
        try {
            const initial = await fetchAnalytics();
            updateDashboardDOM(initial, true);

            const intervalMs = 15000;
            let timer = null;

            async function refreshAnalytics() {
                try {
                    const data = await fetchAnalytics();
                    updateDashboardDOM(data, false);
                } catch (e) {}
            }

            function startTimer() {
                if (timer) return;
                timer = setInterval(refreshAnalytics, intervalMs);
            }

            function stopTimer() {
                if (!timer) return;
                clearInterval(timer);
                timer = null;
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stopTimer();
                } else {
                    refreshAnalytics();
                    startTimer();
                }
            });

            startTimer();
        } catch (e) {
            console.error('analytics load failed', e);
        }
    })();
})();
</script>
@endsection
