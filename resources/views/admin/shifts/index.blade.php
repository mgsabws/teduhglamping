@extends('layouts.admin')
@section('page-title', 'Riwayat Shift Kas')

@section('content')
<div class="space-y-4 sm:space-y-5">

    {{-- Hero --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6" style="--scroll-reveal-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="pointer-events-none absolute -right-20 -top-28 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

        <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14">💰</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200">Operasional Kas</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Riwayat Shift Kas</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">Buka/tutup laci per shift + selisih uang untuk telusuran audit.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-stretch gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Total Shift</span>
                        <span class="block text-sm font-extrabold tabular-nums">{{ number_format((int) ($summary->total ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-lime-400/15 px-3 py-2 ring-1 ring-lime-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-lime-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-lime-100/80">Aktif</span>
                        <span class="block text-sm font-extrabold tabular-nums text-lime-100">{{ number_format((int) ($summary->active ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-amber-400/15 px-3 py-2 ring-1 ring-amber-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-amber-100/80">Shift Berselisih</span>
                        <span class="block text-sm font-extrabold tabular-nums text-amber-100">{{ number_format((int) ($summary->mismatched ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Total Selisih</span>
                        <span class="block text-sm font-extrabold tabular-nums {{ (float) ($summary->variance_sum ?? 0) < 0 ? 'text-rose-300' : 'text-emerald-100' }}">Rp {{ number_format((float) ($summary->variance_sum ?? 0), 0, ',', '.') }}</span>
                    </span>
                </span>
            </div>
        </div>
    </section>

    {{-- Tabel riwayat --}}
    <div data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 80ms;">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Semua Shift</h2>
                <p class="text-[10px] text-gray-400">Diurutkan dari yang paling baru dibuka</p>
            </div>
            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-100">{{ number_format($shifts->total()) }} shift</span>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel riwayat shift" class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-gray-50/90 backdrop-blur">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3">Dibuka</th>
                        <th class="px-4 py-3">Ditutup</th>
                        <th class="px-4 py-3 text-right">Modal</th>
                        <th class="px-4 py-3 text-right">Tunai Masuk</th>
                        <th class="px-4 py-3 text-right">QRIS</th>
                        <th class="px-4 py-3 text-right">Transfer</th>
                        <th class="px-4 py-3 text-right">Seharusnya</th>
                        <th class="px-4 py-3 text-right">Fisik</th>
                        <th class="px-4 py-3 text-center">Selisih</th>
                        <th class="px-4 py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($shifts as $shift)
                        @php
                            $variance = $shift->variance !== null ? (float) $shift->variance : null;
                            $varianceBadge = $variance === null
                                ? ['label' => '—', 'class' => 'bg-gray-100 text-gray-500 ring-gray-200']
                                : ($variance == 0
                                    ? ['label' => 'Cocok ✓', 'class' => 'bg-emerald-100 text-emerald-700 ring-emerald-200']
                                    : ($variance < 0
                                        ? ['label' => 'Kurang Rp '.number_format(abs($variance), 0, ',', '.'), 'class' => 'bg-rose-100 text-rose-700 ring-rose-200']
                                        : ['label' => 'Lebih Rp '.number_format($variance, 0, ',', '.'), 'class' => 'bg-amber-100 text-amber-700 ring-amber-200']));
                        @endphp
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-gray-800">{{ $shift->user?->name ?? '-' }}</span>
                                <p class="text-[10px] text-gray-400">{{ $shift->user?->role ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $shift->opened_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                {{ $shift->closed_at?->format('d/m/Y H:i') ?? '—' }}
                                @if($shift->closed_at === null)
                                    <span class="ml-1 rounded-full bg-lime-100 px-2 py-0.5 text-[9px] font-bold text-lime-700 ring-1 ring-lime-200">Aktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">Rp {{ number_format((float) $shift->opening_cash, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $shift->cash_sales !== null ? 'Rp '.number_format((float) $shift->cash_sales, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $shift->qris_sales !== null ? 'Rp '.number_format((float) $shift->qris_sales, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $shift->transfer_sales !== null ? 'Rp '.number_format((float) $shift->transfer_sales, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-emerald-700">
                                {{ $shift->expected_cash !== null ? 'Rp '.number_format((float) $shift->expected_cash, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $shift->closing_cash_actual !== null ? 'Rp '.number_format((float) $shift->closing_cash_actual, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 {{ $varianceBadge['class'] }}">{{ $varianceBadge['label'] }}</span>
                            </td>
                            <td class="max-w-[220px] px-4 py-3">
                                <p class="truncate text-[11px] text-gray-500" title="{{ $shift->notes }}">{{ $shift->notes ?: '—' }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada shift tercatat. Kasir membuka shift lewat tombol "Buka Kas" di halaman POS.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shifts->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                <div>{{ $shifts->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection