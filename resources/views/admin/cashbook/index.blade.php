@extends('layouts.admin')
@section('page-title', 'Buku Kas Harian')

@section('content')
@php
    $posCash = $posByMethod['POS Tunai'] ?? 0;
    $posNonCash = $posTotal - $posCash;
    $dateLabel = \Illuminate\Support\Carbon::parse($date)->translatedFormat('d F Y');
@endphp

<div class="space-y-4 sm:space-y-5">

    {{-- Hero + pilih tanggal --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6 print:bg-white print:text-black print:shadow-none">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12] print:hidden"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur print:hidden">📒</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200 print:text-emerald-700">Keuangan BUMDes</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Buku Kas Harian</h1>
                    <p class="mt-0.5 text-xs text-emerald-100/80 print:text-gray-600">Penerimaan POS + online terverifikasi + selisih shift — {{ $dateLabel }}</p>
                </div>
            </div>
            <form method="GET" action="{{ route('admin.cashbook.index') }}" class="flex items-center gap-2 print:hidden">
                <input type="date" name="date" value="{{ $date }}"
                       class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm text-white outline-none backdrop-blur [color-scheme:dark]">
                <button type="submit" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-bold text-emerald-950 transition hover:bg-lime-300">Tampilkan</button>
                <a href="{{ route('admin.cashbook.export', ['date' => $date]) }}"
                   class="rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20" title="Unduh CSV">⬇ CSV</a>
                <button type="button" onclick="window.print()"
                        class="rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20" title="Cetak">🖨</button>
            </form>
        </div>
    </section>

    {{-- Kartu ringkasan --}}
    <section class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-5">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-emerald-600">POS Tunai</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-emerald-900">Rp {{ number_format($posCash, 0, ',', '.') }}</p>
            <p class="text-[10px] text-emerald-600/70">masuk ke laci kasir</p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-blue-600">POS Non-Tunai</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-blue-900">Rp {{ number_format($posNonCash, 0, ',', '.') }}</p>
            <p class="text-[10px] text-blue-600/70">QRIS + transfer</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-amber-600">Online Terverifikasi</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-amber-900">Rp {{ number_format($onlineTotal, 0, ',', '.') }}</p>
            <p class="text-[10px] text-amber-600/70">{{ count($onlineRows) }} pembayaran diverifikasi</p>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-rose-600">Selisih Shift</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums {{ $shiftVarianceTotal < 0 ? 'text-rose-700' : 'text-rose-900' }}">Rp {{ number_format($shiftVarianceTotal, 0, ',', '.') }}</p>
            <p class="text-[10px] text-rose-600/70">{{ $shiftMismatched }} shift berselisih · {{ $activeShifts }} aktif</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm col-span-2 lg:col-span-1">
            <p class="text-[10px] font-semibold text-gray-500">Total Hari Ini</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-gray-900">Rp {{ number_format($grandTotal, 0, ',', '.') }}</p>
            <p class="text-[10px] text-gray-400">{{ $posCount }} transaksi POS</p>
        </div>
    </section>

    {{-- Shift ditutup hari ini --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Shift Ditutup Hari Ini</h2>
            <p class="text-[10px] text-gray-400">Selisih uang laci vs catatan sistem (audit trail per shift)</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3">Ref</th>
                        <th class="px-4 py-3 text-center">Buka → Tutup</th>
                        <th class="px-4 py-3 text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($shiftRows as $row)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-4 py-3 font-semibold text-gray-800">{{ $row['cashier'] }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row['reference'] }}</td>
                            <td class="px-4 py-3 text-center text-xs text-gray-600">{{ $row['opened'] }} → {{ $row['closed'] }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($row['variance'] == 0)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">Cocok ✓</span>
                                @elseif($row['variance'] < 0)
                                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[10px] font-bold text-rose-700 ring-1 ring-rose-200">Kurang Rp {{ number_format(abs($row['variance']), 0, ',', '.') }}</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200">Lebih Rp {{ number_format($row['variance'], 0, ',', '.') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-400">Tidak ada shift yang ditutup pada {{ $dateLabel }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Online terverifikasi --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Pembayaran Online Terverifikasi</h2>
            <p class="text-[10px] text-gray-400">Pemasukan reservasi yang diverifikasi admin hari ini</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3 text-center">Kanal</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($onlineRows as $row)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $row['time'] }} WIB</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ $row['order_code'] }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold text-gray-600">{{ $row['channel'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-emerald-700">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-400">Tidak ada pembayaran online terverifikasi pada {{ $dateLabel }}.</td></tr>
                    @endforelse
                </tbody>
                @if($onlineRows)
                    <tfoot>
                        <tr class="border-t-2 border-gray-200 bg-gray-50 font-bold">
                            <td colspan="3" class="px-4 py-3 text-xs text-gray-500">Total online</td>
                            <td class="px-4 py-3 text-right tabular-nums text-emerald-800">Rp {{ number_format($onlineTotal, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>

    <p class="pb-2 text-center text-[10px] text-gray-400 print:hidden">
        Buku kas otomatis dari transaksi POS, pembayaran terverifikasi, dan shift kas · {{ $dateLabel }}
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