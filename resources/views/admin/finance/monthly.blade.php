@extends('layouts.admin')
@section('page-title', 'Rekap Keuangan Bulanan')

@section('content')
@php
    $netPositive = $summary['neto'] >= 0;
@endphp

<div class="space-y-4 sm:space-y-5">

    {{-- Hero + pilih bulan --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6 print:bg-white print:text-black print:shadow-none">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12] print:hidden"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur print:hidden">📈</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200 print:text-emerald-700">Keuangan BUMDes · LPJ</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Rekap {{ $monthLabel }}</h1>
                    <p class="mt-0.5 text-xs text-emerald-100/80 print:text-gray-600">Penerimaan, pengeluaran &amp; neto satu bulan — siap export/cetak untuk pertanggungjawaban</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <a href="{{ route('admin.finance.index', ['month' => $previousMonth]) }}"
                   class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20" aria-label="Bulan sebelumnya">&lsaquo;</a>
                <form method="GET" action="{{ route('admin.finance.index') }}" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ $month }}"
                           class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm text-white outline-none backdrop-blur [color-scheme:dark]">
                    <button type="submit" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-bold text-emerald-950 transition hover:bg-lime-300">Tampilkan</button>
                </form>
                <a href="{{ route('admin.finance.index', ['month' => $nextMonth]) }}"
                   class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20" aria-label="Bulan berikutnya">&rsaquo;</a>
                <a href="{{ route('admin.finance.export', ['month' => $month]) }}"
                   class="rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20" title="Unduh CSV">⬇ CSV</a>
                <button type="button" onclick="window.print()"
                        class="rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20" title="Cetak">🖨</button>
            </div>
        </div>
    </section>

    {{-- Kartu neto besar --}}
    <section class="grid grid-cols-1 gap-2 sm:gap-3 sm:grid-cols-3 print:text-black">
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 shadow-sm">
            <p class="text-[10px] font-semibold text-emerald-700">Total Penerimaan</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-900">Rp {{ number_format($summary['penerimaan'], 0, ',', '.') }}</p>
            <p class="text-[10px] text-emerald-700/70">{{ $summary['online']['count'] + $summary['offline']['count'] }} transaksi (online + POS)</p>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 shadow-sm">
            <p class="text-[10px] font-semibold text-rose-600">Total Pengeluaran</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-rose-900">Rp {{ number_format($summary['expenses']['total'], 0, ',', '.') }}</p>
            <p class="text-[10px] text-rose-600/70">{{ $summary['expenses']['count'] }} entri</p>
        </div>
        <div class="rounded-xl border p-4 shadow-sm {{ $netPositive ? 'border-emerald-300 bg-emerald-100' : 'border-rose-300 bg-rose-100' }}">
            <p class="text-[10px] font-semibold {{ $netPositive ? 'text-emerald-700' : 'text-rose-700' }}">NETO ({{ $netPositive ? 'Surplus' : 'Defisit' }})</p>
            <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $netPositive ? 'text-emerald-900' : 'text-rose-900' }}">Rp {{ number_format($summary['neto'], 0, ',', '.') }}</p>
            <p class="text-[10px] {{ $netPositive ? 'text-emerald-700/70' : 'text-rose-700/70' }}">Penerimaan − pengeluaran</p>
        </div>
    </section>

    {{-- Rincian penerimaan --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm print:text-black">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Penerimaan — {{ $monthLabel }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[480px] text-sm">
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td class="px-4 py-3 text-gray-700">🌐 Pemasukan online terverifikasi <span class="text-xs text-gray-400">({{ $summary['online']['count'] }} pembayaran)</span></td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums text-emerald-700">Rp {{ number_format($summary['online']['total'], 0, ',', '.') }}</td>
                    </tr>
                    @foreach($summary['offline']['by_method'] as $method => $agg)
                        <tr>
                            <td class="px-4 py-3 text-gray-700">🏪 POS {{ $methodLabels[$method] ?? strtoupper((string) $method) }} <span class="text-xs text-gray-400">({{ $agg['count'] }} trx)</span></td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-emerald-700">Rp {{ number_format($agg['total'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @if($summary['offline']['count'] === 0)
                        <tr><td class="px-4 py-3 text-gray-400" colspan="2">Belum ada transaksi POS bulan ini.</td></tr>
                    @endif
                    <tr class="bg-gray-50 font-bold">
                        <td class="px-4 py-3 text-gray-800">TOTAL PENERIMAAN</td>
                        <td class="px-4 py-3 text-right tabular-nums text-emerald-800">Rp {{ number_format($summary['penerimaan'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Rincian pengeluaran --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm print:text-black">
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Pengeluaran per kategori</h2>
            <a href="{{ route('admin.expenses.index', ['month' => $month]) }}" class="text-[11px] font-bold text-rose-600 underline print:hidden">Kelola pengeluaran →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[480px] text-sm">
                <tbody class="divide-y divide-gray-100">
                    @forelse($summary['expenses']['by_category'] as $category => $agg)
                        <tr>
                            <td class="px-4 py-3 text-gray-700">💸 {{ $categories[$category] ?? $category }} <span class="text-xs text-gray-400">({{ $agg['count'] }} entri)</span></td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-rose-700">Rp {{ number_format($agg['total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-3 text-gray-400" colspan="2">Belum ada pengeluaran tercatat bulan ini.</td></tr>
                    @endforelse
                    <tr class="bg-gray-50 font-bold">
                        <td class="px-4 py-3 text-gray-800">TOTAL PENGELUARAN</td>
                        <td class="px-4 py-3 text-right tabular-nums text-rose-800">Rp {{ number_format($summary['expenses']['total'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <p class="pb-2 text-center text-[10px] text-gray-400 print:hidden">
        Sumber: pembayaran online terverifikasi + transaksi POS (void otomatis exclude) + catatan pengeluaran ·
        Penerimaan harian: <a href="{{ route('admin.cashbook.index') }}" class="font-semibold text-emerald-700 underline">Buku Kas Harian</a>
    </p>
</div>

<style>
    @media print {
        aside, nav, footer, .print\:hidden { display: none !important; }
        body { background: #fff !important; }
        section { box-shadow: none !important; break-inside: avoid; }
    }
</style>
@endsection