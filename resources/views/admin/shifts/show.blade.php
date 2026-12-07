@extends('layouts.admin')
@section('page-title', 'Detail Shift #'.$shift->id)

@section('content')
@php
    $variance = $shift->variance !== null ? (float) $shift->variance : null;
    $statusBadge = $shift->closed_at === null
        ? ['label' => '🟢 AKTIF', 'class' => 'bg-lime-100 text-lime-700 ring-lime-200']
        : ($variance === null
            ? ['label' => 'TUTUP', 'class' => 'bg-gray-100 text-gray-600 ring-gray-200']
            : ($variance == 0
                ? ['label' => 'COCOK ✓', 'class' => 'bg-emerald-100 text-emerald-700 ring-emerald-200']
                : ($variance < 0
                    ? ['label' => 'KURANG Rp '.number_format(abs($variance), 0, ',', '.'), 'class' => 'bg-rose-100 text-rose-700 ring-rose-200']
                    : ['label' => 'LEBIH Rp '.number_format($variance, 0, ',', '.'), 'class' => 'bg-amber-100 text-amber-700 ring-amber-200'])));
@endphp

<div class="mx-auto max-w-5xl space-y-4 sm:space-y-5">

    {{-- Header --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <a href="{{ route('admin.shifts.index') }}" aria-label="Kembali ke riwayat shift"
                   class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20">←</a>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200">Telusur Audit Shift · #{{ $shift->id }}</p>
                    <h1 class="mt-0.5 truncate text-xl font-extrabold tracking-tight sm:text-2xl">{{ $shift->user?->name ?? 'Kasir' }}</h1>
                    <p class="mt-0.5 text-xs text-emerald-100/80">
                        Dibuka {{ $shift->opened_at?->format('d/m/Y H:i') }}
                        · {{ $shift->closed_at !== null ? 'Ditutup '.$shift->closed_at->format('d/m/Y H:i') : 'Masih berjalan (s.d. sekarang)' }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-bold ring-1 {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                <button type="button" onclick="window.print()"
                        class="rounded-xl bg-white/10 px-4 py-2 text-xs font-bold ring-1 ring-white/15 transition hover:bg-white/20 print:hidden">
                    🖨 Cetak
                </button>
            </div>
        </div>
    </section>

    {{-- Ringkasan uang --}}
    <section data-scroll-reveal class="rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm sm:p-5" style="--scroll-reveal-delay: 60ms;">
        <h2 class="text-sm font-bold text-gray-800">Ringkasan Uang</h2>
        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-lg border border-gray-100 bg-gray-50/60 p-3">
                <p class="text-[10px] font-semibold text-gray-500">Modal Awal</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-gray-800">Rp {{ number_format((float) $shift->opening_cash, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-lg border border-emerald-100 bg-emerald-50/60 p-3">
                <p class="text-[10px] font-semibold text-emerald-600">Tunai Masuk</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-emerald-800">Rp {{ number_format((float) ($shift->cash_sales ?? $cashSales), 0, ',', '.') }}</p>
            </div>
            <div class="rounded-lg border border-blue-100 bg-blue-50/60 p-3">
                <p class="text-[10px] font-semibold text-blue-600">QRIS</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-blue-800">Rp {{ number_format((float) ($shift->qris_sales ?? ($byMethod['qris']['amount'] ?? 0)), 0, ',', '.') }}</p>
            </div>
            <div class="rounded-lg border border-indigo-100 bg-indigo-50/60 p-3">
                <p class="text-[10px] font-semibold text-indigo-600">Transfer</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-indigo-800">Rp {{ number_format((float) ($shift->transfer_sales ?? ($byMethod['transfer']['amount'] ?? 0)), 0, ',', '.') }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-3">
                <p class="text-[10px] font-semibold text-gray-500">Seharusnya</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-gray-900">Rp {{ number_format($expectedCash, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-3">
                <p class="text-[10px] font-semibold text-gray-500">Fisik</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-gray-900">
                    {{ $shift->closing_cash_actual !== null ? 'Rp '.number_format((float) $shift->closing_cash_actual, 0, ',', '.') : '—' }}
                </p>
            </div>
        </div>
        @if($shift->notes)
            <p class="mt-3 rounded-lg border border-gray-100 bg-gray-50/60 px-3 py-2 text-[11px] text-gray-600">
                <span class="font-semibold">Catatan penutupan:</span> {{ $shift->notes }}
            </p>
        @endif
        <p class="mt-2 text-[10px] text-gray-400">
            {{ $transactionCount }} transaksi dalam shift · total semua metode Rp {{ number_format($transactionTotal, 0, ',', '.') }}
            @if($shift->closed_at === null) · dihitung langsung sampai sekarang @endif
        </p>
    </section>

    {{-- Transaksi dalam shift --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 100ms;">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Transaksi dalam Shift</h2>
            <p class="text-[10px] text-gray-400">
                Hanya transaksi kasir ini antara jam buka s/d {{ $shift->closed_at !== null ? 'jam tutup' : 'sekarang' }} —
                transaksi setelah shift ditutup milik shift berikutnya dan tidak dihitung.
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Ref</th>
                        <th class="px-4 py-3">Item</th>
                        <th class="px-4 py-3 text-center">Metode</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-600">{{ $trx->created_at?->format('d/m H:i') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-gray-500">POS-{{ str_pad((string) $trx->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td class="max-w-[320px] px-4 py-3">
                                <p class="truncate text-[11px] text-gray-700" title="{{ $trx->details->map(fn ($d) => $d->quantity.'× '.($d->product?->name ?? $d->unit?->name))->implode(', ') }}">
                                    {{ $trx->details->map(fn ($d) => $d->quantity.'× '.($d->product?->name ?? $d->unit?->name))->implode(', ') ?: '—' }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600">{{ strtoupper($trx->payment_method) }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold tabular-nums text-gray-800">Rp {{ number_format((float) $trx->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-400">Tidak ada transaksi POS pada rentang shift ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($transactions->isNotEmpty())
                    <tfoot>
                        <tr class="border-t-2 border-gray-200 bg-gray-50 font-bold">
                            <td colspan="4" class="px-4 py-3 text-xs text-gray-500">Total {{ $transactionCount }} transaksi</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-emerald-800">Rp {{ number_format($transactionTotal, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</div>

<style>
    @media print {
        .tech-grid, aside, nav, footer, .print\:hidden { display: none !important; }
        body { background: #fff !important; }
        section { box-shadow: none !important; border: 1px solid #e5e7eb !important; break-inside: avoid; }
    }
</style>
@endsection