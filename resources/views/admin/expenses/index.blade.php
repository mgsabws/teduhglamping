@extends('layouts.admin')
@section('page-title', 'Keuangan Bulanan')

@section('content')
@php
    $monthLabel = \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');
    $netPositive = $summary['neto'] >= 0;
    $methodLabels = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];
@endphp

<div class="space-y-4 sm:space-y-5">

    {{-- Hero + pilih bulan --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6 print:bg-white print:text-black print:shadow-none">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12] print:hidden"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur print:hidden">💰</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200 print:text-emerald-700">Keuangan BUMDes · LPJ</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Keuangan {{ $monthLabel }}</h1>
                    <p class="mt-0.5 text-xs text-emerald-100/80 print:text-gray-600">Penerimaan, pengeluaran &amp; neto satu bulan — catat biaya dan export untuk pertanggungjawaban</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <a href="{{ route('admin.keuangan.index', ['month' => $previousMonth]) }}"
                   class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20" aria-label="Bulan sebelumnya">&lsaquo;</a>
                <form method="GET" action="{{ route('admin.keuangan.index') }}" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ $month }}"
                           class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm text-white outline-none backdrop-blur [color-scheme:dark]">
                    <button type="submit" class="rounded-xl bg-lime-400 px-4 py-2 text-sm font-bold text-emerald-950 transition hover:bg-lime-300">Tampilkan</button>
                </form>
                <a href="{{ route('admin.keuangan.index', ['month' => $nextMonth]) }}"
                   class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20" aria-label="Bulan berikutnya">&rsaquo;</a>
                <a href="{{ route('admin.keuangan.export', ['month' => $month]) }}"
                   class="rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20" title="Unduh CSV rekap + pengeluaran">⬇ CSV</a>
                <button type="button" onclick="window.print()"
                        class="rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20" title="Cetak lembar LPJ">🖨 Cetak</button>
            </div>
        </div>
    </section>

    {{-- Kartu ringkasan bulan --}}
    <section class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-5 print:text-black">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-emerald-600">Online Terverifikasi</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-emerald-900">Rp {{ number_format($summary['online']['total'], 0, ',', '.') }}</p>
            <p class="text-[10px] text-emerald-600/70">{{ $summary['online']['count'] }} pembayaran</p>
        </div>
        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-blue-600">POS (Semua Metode)</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-blue-900">Rp {{ number_format($summary['offline']['total'], 0, ',', '.') }}</p>
            <p class="text-[10px] text-blue-600/70">{{ $summary['offline']['count'] }} transaksi</p>
        </div>
        <div class="rounded-xl border border-emerald-300 bg-emerald-100/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-emerald-700">Total Penerimaan</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-emerald-900">Rp {{ number_format($summary['penerimaan'], 0, ',', '.') }}</p>
            <p class="text-[10px] text-emerald-700/70">online + POS</p>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3 shadow-sm">
            <p class="text-[10px] font-semibold text-rose-600">Pengeluaran</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-rose-900">Rp {{ number_format($summary['expenses']['total'], 0, ',', '.') }}</p>
            <p class="text-[10px] text-rose-600/70">{{ $summary['expenses']['count'] }} entri bulan ini</p>
        </div>
        <div class="rounded-xl border p-3 shadow-sm col-span-2 lg:col-span-1 {{ $netPositive ? 'border-emerald-300 bg-emerald-50' : 'border-rose-300 bg-rose-100' }}">
            <p class="text-[10px] font-semibold {{ $netPositive ? 'text-emerald-700' : 'text-rose-700' }}">NETO ({{ $netPositive ? 'Surplus' : 'Defisit' }})</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums {{ $netPositive ? 'text-emerald-900' : 'text-rose-900' }}">Rp {{ number_format($summary['neto'], 0, ',', '.') }}</p>
            <p class="text-[10px] {{ $netPositive ? 'text-emerald-700/70' : 'text-rose-700/70' }}">Penerimaan − pengeluaran</p>
        </div>
    </section>

    {{-- Tren penerimaan 6 bulan (pengganti halaman Laporan — server-rendered, print-friendly) --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm print:text-black">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Tren Penerimaan 6 Bulan</h2>
            <p class="text-[10px] text-gray-400 print:hidden">Online terverifikasi + POS (void otomatis exclude) — angka yang sama dengan kartu ringkasan</p>
        </div>
        @php
            $trendMax = max(array_map(fn (array $t): float => $t['total'], $trend));
        @endphp
        <div class="flex h-40 items-end gap-1.5 px-4 pt-4 sm:gap-2.5">
            @foreach($trend as $t)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $t['month'] }}: Rp {{ number_format($t['total'], 0, ',', '.') }}">
                    <span class="text-[9px] font-semibold tabular-nums text-gray-500">{{ $t['total'] >= 1000000 ? number_format($t['total'] / 1000000, 1, ',', '').'jt' : ($t['total'] > 0 ? number_format($t['total'] / 1000, 0, ',', '').'rb' : '') }}</span>
                    <div class="w-full rounded-t-md {{ $t['month'] === $month ? 'bg-gradient-to-t from-emerald-600 to-lime-400' : 'bg-emerald-200' }}"
                         style="height: {{ $trendMax > 0 ? max(3, (int) round($t['total'] / $trendMax * 100)) : 3 }}%;"></div>
                    <span class="text-[9px] font-bold {{ $t['month'] === $month ? 'text-emerald-700' : 'text-gray-400' }}">{{ $t['label'] }}</span>
                </div>
            @endforeach
        </div>
        <div class="px-4 pb-3 pt-1">
            <p class="text-[9px] text-gray-400">Batang hijau tua = bulan terpilih · nilai dalam jutaan Rp (hover untuk nominal penuh)</p>
        </div>
    </section>

    {{-- Rincian: penerimaan per sumber & pengeluaran per kategori --}}
    <section class="grid gap-3 sm:gap-4 lg:grid-cols-2 print:text-black">
        <div data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-4 py-3">
                <h2 class="text-sm font-bold text-gray-800">Rincian Penerimaan</h2>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td class="px-4 py-2.5 text-gray-700">🌐 Online terverifikasi <span class="text-xs text-gray-400">({{ $summary['online']['count'] }} pembayaran)</span></td>
                        <td class="px-4 py-2.5 text-right font-bold tabular-nums text-emerald-700">Rp {{ number_format($summary['online']['total'], 0, ',', '.') }}</td>
                    </tr>
                    @foreach($summary['offline']['by_method'] as $method => $agg)
                        <tr>
                            <td class="px-4 py-2.5 text-gray-700">🏪 POS {{ $methodLabels[$method] ?? strtoupper((string) $method) }} <span class="text-xs text-gray-400">({{ $agg['count'] }} trx)</span></td>
                            <td class="px-4 py-2.5 text-right font-bold tabular-nums text-emerald-700">Rp {{ number_format($agg['total'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @if($summary['online']['count'] === 0 && $summary['offline']['count'] === 0)
                        <tr><td colspan="2" class="px-4 py-6 text-center text-xs text-gray-400">Belum ada penerimaan bulan ini.</td></tr>
                    @endif
                    <tr class="bg-gray-50 font-bold">
                        <td class="px-4 py-2.5 text-gray-800">TOTAL PENERIMAAN</td>
                        <td class="px-4 py-2.5 text-right tabular-nums text-emerald-800">Rp {{ number_format($summary['penerimaan'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-4 py-3">
                <h2 class="text-sm font-bold text-gray-800">Rincian Pengeluaran per Kategori</h2>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                    @forelse($summary['expenses']['by_category'] as $category => $agg)
                        <tr>
                            <td class="px-4 py-2.5 text-gray-700">💸 {{ $categories[$category] ?? $category }} <span class="text-xs text-gray-400">({{ $agg['count'] }} entri)</span></td>
                            <td class="px-4 py-2.5 text-right font-bold tabular-nums text-rose-700">Rp {{ number_format($agg['total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-4 py-6 text-center text-xs text-gray-400">Belum ada pengeluaran bulan ini.</td></tr>
                    @endforelse
                    <tr class="bg-gray-50 font-bold">
                        <td class="px-4 py-2.5 text-gray-800">TOTAL PENGELUARAN</td>
                        <td class="px-4 py-2.5 text-right tabular-nums text-rose-800">Rp {{ number_format($summary['expenses']['total'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Pengeluaran per kasir pencatat (monitoring owner) --}}
    @if($byUser->isNotEmpty())
        <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-4 py-3">
                <h2 class="text-sm font-bold text-gray-800">👥 Pengeluaran per Kasir — {{ $monthLabel }}</h2>
                <p class="text-[10px] text-gray-400">Kasir makanan & minuman mencatat belanjaannya sendiri — admin cukup memantau</p>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-2.5">Kasir</th>
                        <th class="px-4 py-2.5 text-right">Entri</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($byUser as $row)
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-gray-800">{{ $row->user?->name ?? '— (tanpa pencatat)' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-gray-600">{{ $row->entries_count }}</td>
                            <td class="px-4 py-2.5 text-right font-bold tabular-nums text-rose-700">Rp {{ number_format((float) $row->entries_total, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    {{-- Form catat / edit pengeluaran --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm print:hidden">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">{{ $editing ? '✏️ Edit Pengeluaran #'.$editing->id : '➕ Catat Pengeluaran' }}</h2>
            <p class="text-[10px] text-gray-400">Belanja bahan, operasional, maintenance, honor, kegiatan — semua biaya BUMDes tercatat di sini. <span class="font-semibold text-rose-500">Foto nota WAJIB diunggah jika pembelian ada notanya</span> (basis pertanggungjawaban LPJ)</p>
        </div>
        <form method="POST" action="{{ $editing ? route('admin.keuangan.update', $editing) : route('admin.keuangan.store') }}" enctype="multipart/form-data" class="grid gap-3 px-4 py-4 sm:grid-cols-2 lg:grid-cols-5">
            @csrf
            @if($editing) @method('PUT') @endif
            <div>
                <label class="text-xs font-semibold text-gray-500" for="exp-date">Tanggal *</label>
                <input id="exp-date" type="date" name="date" required value="{{ old('date', $editing?->date?->toDateString() ?? $today) }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30 [color-scheme:light]">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="exp-category">Kategori *</label>
                <select id="exp-category" name="category" required
                        class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $editing?->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="exp-amount">Nominal (Rp) *</label>
                <input id="exp-amount" type="number" name="amount" min="1" step="1000" required placeholder="mis. 150000"
                       value="{{ old('amount', $editing ? (int) $editing->amount : '') }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
            </div>
            <div class="lg:col-span-1">
                <label class="text-xs font-semibold text-gray-500" for="exp-note">Catatan</label>
                <input id="exp-note" type="text" name="note" maxlength="255" placeholder="mis. gula kopi pasar pagi"
                       value="{{ old('note', $editing?->note) }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
            </div>
            <div class="sm:col-span-2 lg:col-span-5">
                <label class="text-xs font-semibold text-gray-500" for="exp-receipt">📷 Foto Nota Pembelian <span class="font-normal text-gray-400">— WAJIB DIISI JIKA ADA NOTA (jpeg/png/jpg/webp, maks 5 MB)</span></label>
                <input id="exp-receipt" type="file" name="receipt" accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2 text-sm text-gray-600 outline-none transition file:mr-3 file:rounded-lg file:border-0 file:bg-rose-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-rose-700 hover:file:bg-rose-200 focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
                @if($editing && $editing->images->isNotEmpty())
                    @php $currentReceipt = $editing->images->first(); @endphp
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <a href="{{ $currentReceipt->url() }}" target="_blank" rel="noopener" title="Buka nota penuh">
                            <img src="{{ $currentReceipt->url() }}" alt="Nota saat ini" class="h-16 w-16 rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                        </a>
                        <label class="flex items-center gap-1.5 text-xs text-gray-500">
                            <input type="checkbox" name="remove_receipt" value="1" class="rounded border-gray-300 text-rose-600 focus:ring-rose-400">
                            Hapus foto nota (centang jika notanya dibuang)
                        </label>
                    </div>
                @endif
                @error('receipt') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                <button type="submit"
                        class="w-full rounded-xl {{ $editing ? 'bg-amber-600 hover:bg-amber-700' : 'bg-rose-700 hover:bg-rose-800' }} py-2.5 text-sm font-bold text-white transition sm:w-auto sm:px-6">
                    {{ $editing ? 'Simpan Perubahan' : '💸 Catat Pengeluaran' }}
                </button>
                @if($editing)
                    <a href="{{ route('admin.keuangan.index', ['month' => $month]) }}"
                       class="shrink-0 rounded-xl border border-gray-200 px-3 py-2.5 text-sm font-bold text-gray-500 transition hover:bg-gray-50">Batal</a>
                @endif
            </div>
            @error('date') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-5">{{ $message }}</p> @enderror
            @error('category') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-5">{{ $message }}</p> @enderror
            @error('amount') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-5">{{ $message }}</p> @enderror
        </form>
    </section>

    {{-- Tabel pengeluaran bulan ini --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Daftar Pengeluaran {{ $monthLabel }}</h2>
            <p class="text-[10px] text-gray-400">Semua biaya bulan berjalan — edit/hapus tercatat di Log Aktivitas</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3">Foto Nota</th>
                        <th class="px-4 py-3">Dicatat</th>
                        <th class="px-4 py-3 pr-5 text-right print:hidden">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($expenses as $expense)
                        <tr class="hover:bg-rose-50/40 transition-colors">
                            <td class="px-4 py-3 tabular-nums text-gray-700">{{ $expense->date?->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[10px] font-bold text-rose-700 ring-1 ring-rose-200">{{ $categories[$expense->category] ?? $expense->category }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-rose-700">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                            <td class="max-w-[220px] truncate px-4 py-3 text-xs text-gray-500" title="{{ $expense->note }}">{{ $expense->note ?: '—' }}</td>
                            <td class="px-4 py-3">
                                @php $receipt = $expense->images->first(); @endphp
                                @if($receipt)
                                    <a href="{{ $receipt->url() }}" target="_blank" rel="noopener" title="{{ $receipt->alt }} — buka nota penuh">
                                        <img src="{{ $receipt->url() }}" alt="Nota pengeluaran #{{ $expense->id }}" loading="lazy"
                                             class="h-10 w-10 rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition hover:outline-emerald-400">
                                    </a>
                                @else
                                    <span class="text-xs text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $expense->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 pr-5 print:hidden">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.keuangan.index', ['month' => $month, 'edit' => $expense->id]) }}"
                                       class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700">Edit</a>
                                    <form method="POST" action="{{ route('admin.keuangan.destroy', $expense) }}"
                                          onsubmit="return confirm('Hapus pengeluaran Rp {{ number_format((float) $expense->amount, 0, ',', '.') }} ({{ $expense->date?->format('d/m/Y') }})?{{ $expense->images->isNotEmpty() ? ' Foto nota ikut terhapus.' : '' }}');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada pengeluaran tercatat pada {{ $monthLabel }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="pb-2 text-center text-[10px] text-gray-400 print:hidden">
        Rincian harian per kasir: <a href="{{ route('admin.cashbook.index') }}" class="font-semibold text-emerald-700 underline">Buku Kas Harian</a> ·
        Angka dari pembayaran terverifikasi + POS (void otomatis exclude) + catatan pengeluaran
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