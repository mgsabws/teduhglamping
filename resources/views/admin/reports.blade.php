@extends('layouts.admin')
@section('page-title', 'Laporan Terpadu')


@section('content')
<div x-data="reportsPage()" x-init="init()" class="space-y-4 sm:space-y-5">
    {{-- Header + filter --}}
    <div data-scroll-reveal class="flex flex-wrap items-end justify-between gap-3" style="--scroll-reveal-delay:0ms;">
        <div>
            <p class="text-[11px] font-semibold text-green-700">Laporan Keuangan</p>
            <h1 class="mt-0.5 text-xl font-bold text-gray-900 sm:text-2xl">Laporan Terpadu</h1>
            <p class="text-xs text-gray-500 sm:text-sm">Pendapatan online dan POS mengikuti tanggal transaksi dibuat, seperti dasbor admin.</p>
        </div>
        <div class="flex items-center gap-2 print:hidden">
            <button @click="exportCsv()" :disabled="transactions.length === 0" class="rounded-xl border border-green-200 bg-green-50 px-4 py-2 text-sm font-semibold text-green-800 transition hover:bg-green-100 disabled:opacity-50 inline-flex items-center gap-1.5"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg> Export CSV</button>
            <button @click="printReport()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 inline-flex items-center gap-1.5"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg> Cetak</button>
        </div>
    </div>

    <div data-scroll-reveal class="card-hover-lift rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4 print:hidden" style="--scroll-reveal-delay:60ms;">
        <div class="flex flex-wrap items-end gap-2 sm:gap-3">
            <div>
                <label for="from" class="text-xs font-semibold text-gray-500">Dari Tanggal</label>
                <input id="from" type="date" x-model="from" class="mt-1 rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
            <div>
                <label for="to" class="text-xs font-semibold text-gray-500">Sampai Tanggal</label>
                <input id="to" type="date" x-model="to" class="mt-1 rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600">
            </div>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" @click="setDate('all')" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-green-300 hover:text-green-700">Semua Data</button>
                <button type="button" @click="setDate('today')" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-green-300 hover:text-green-700">Hari Ini</button>
                <button type="button" @click="setDate('week')" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-green-300 hover:text-green-700">Minggu Ini</button>
                <button type="button" @click="setDate('30days')" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-green-300 hover:text-green-700">30 Hari</button>
                <button type="button" @click="setDate('month')" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-green-300 hover:text-green-700">Bulan Ini</button>
            </div>
            <button @click="load()" :disabled="loading" class="rounded-xl bg-green-700 px-5 py-2 text-sm font-bold text-white transition hover:bg-green-800 disabled:opacity-60 inline-flex items-center gap-1.5"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg> Tampilkan</button>
            <a :href="`/api/admin/reports/export?from=${from}&to=${to}`"
               class="rounded-xl border border-green-300 bg-white px-4 py-2 text-sm font-bold text-green-800 transition hover:bg-green-50 inline-flex items-center gap-1.5"
               title="Unduh transaksi periode ini sebagai CSV (Excel)">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg> Unduh CSV
            </a>
            <span class="text-xs text-gray-400 sm:ml-auto" x-text="'Periode: ' + from + ' s/d ' + to"></span>
        </div>
    </div>

    <div class="card-hover-lift flex flex-col gap-2 rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-4 print:hidden">
        <div class="flex-1">
            <label for="transaction-search" class="text-xs font-semibold text-gray-600">Cari transaksi</label>
            <input id="transaction-search" type="search" x-model="searchQuery"
                   placeholder="No. transaksi TRX/POS, ID gateway, kode order, pelanggan..."
                   class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-600 sm:max-w-xl">
        </div>
        <p class="text-xs text-gray-500" x-text="`${filteredTransactions.length} transaksi ditemukan dalam periode terpilih`"></p>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4">
        <div data-scroll-reveal class="card-hover-lift rounded-xl border border-green-200 bg-green-50/70 p-3 shadow-sm sm:p-4" style="--scroll-reveal-delay:120ms;">
            <p class="text-[11px] font-semibold text-green-700">Total Pendapatan</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-green-900 sm:text-2xl" x-text="formatIDR(summary.total_revenue)"></p>
            <p class="text-[11px] text-green-700/80"><span x-text="summary.total_transactions ?? 0"></span> transaksi</p>
        </div>
        <div data-scroll-reveal class="card-hover-lift rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4" style="--scroll-reveal-delay:170ms;">
            <p class="text-[11px] font-semibold text-amber-700">Online (Reservasi)</p>
            <p class="mt-1 text-lg font-bold tabular-nums text-amber-800 sm:text-xl" x-text="formatIDR(summary.online_revenue)"></p>
            <p class="text-[11px] text-gray-400"><span x-text="summary.online_transactions ?? 0"></span> transaksi</p>
        </div>
        <div data-scroll-reveal class="card-hover-lift rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4" style="--scroll-reveal-delay:220ms;">
            <p class="text-[11px] font-semibold text-fuchsia-700">POS / Offline</p>
            <p class="mt-1 text-lg font-bold tabular-nums text-fuchsia-800 sm:text-xl" x-text="formatIDR(summary.offline_revenue)"></p>
            <p class="text-[11px] text-gray-400"><span x-text="summary.pos_transactions ?? 0"></span> transaksi</p>
        </div>
        <div data-scroll-reveal class="card-hover-lift rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4" style="--scroll-reveal-delay:270ms;">
            <p class="text-[11px] font-semibold text-gray-600">Jumlah Transaksi</p>
            <p class="mt-1 text-lg font-bold tabular-nums text-gray-900 sm:text-xl" x-text="(summary.total_transactions ?? 0).toLocaleString('id-ID')"></p>
            <p class="text-[11px] text-gray-400">dalam periode</p>
        </div>
    </div>

    {{-- Rekonsiliasi keuangan --}}
    <template x-if="reconciliation">
        <div data-scroll-reveal class="card-hover-lift rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4" style="--scroll-reveal-delay:100ms;">
            <div class="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5">
                <div>
                    <h2 class="text-sm font-bold text-gray-800 sm:text-base">Rekonsiliasi Keuangan</h2>
                    <p class="text-[11px] text-gray-500 sm:text-xs">Aliran dana per kanal — cocokkan dengan mutasi rekening &amp; dashboard Midtrans</p>
                </div>
            </div>
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-blue-100 bg-blue-50/60 p-2.5">
                    <p class="text-[10px] font-semibold text-blue-700">Midtrans (otomatis)</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-blue-900" x-text="formatIDR(reconciliation.online.midtrans.total_amount)"></p>
                    <p class="text-[10px] text-blue-700/70"><span x-text="reconciliation.online.midtrans.transactions"></span> trx</p>
                    <template x-if="reconciliation.online.midtrans.transactions > 0">
                        <p class="mt-1 border-t border-blue-100 pt-1 text-[10px] text-blue-800">
                            Estimasi biaya MDR <span x-text="reconciliation.online.midtrans.estimated_fee_rate"></span>%:
                            <b class="tabular-nums" x-text="'− ' + formatIDR(reconciliation.online.midtrans.estimated_fee)"></b>
                            → net <b class="tabular-nums" x-text="formatIDR(reconciliation.online.midtrans.estimated_net)"></b>
                        </p>
                    </template>
                </div>
                <div class="rounded-lg border border-amber-100 bg-amber-50/60 p-2.5">
                    <p class="text-[10px] font-semibold text-amber-700">Transfer Manual</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-amber-900" x-text="formatIDR(reconciliation.online.manual.total_amount)"></p>
                    <p class="text-[10px] text-amber-700/70"><span x-text="reconciliation.online.manual.transactions"></span> trx terverifikasi</p>
                </div>
                <div class="rounded-lg border border-fuchsia-100 bg-fuchsia-50/60 p-2.5">
                    <p class="text-[10px] font-semibold text-fuchsia-700">POS / Kasir</p>
                    <p class="mt-0.5 text-sm font-bold tabular-nums text-fuchsia-900" x-text="formatIDR(reconciliation.pos.total_amount)"></p>
                    <p class="text-[10px] text-fuchsia-700/70"><span x-text="reconciliation.pos.transactions"></span> trx</p>
                    <div class="mt-1 flex flex-wrap gap-x-2 border-t border-fuchsia-100 pt-1 text-[10px] text-fuchsia-800">
                        <template x-for="m in reconciliation.pos.by_method" :key="m.method">
                            <span x-show="m.transactions > 0"><span x-text="m.label"></span>: <b class="tabular-nums" x-text="formatIDR(m.total_amount)"></b></span>
                        </template>
                    </div>
                </div>
                <div class="rounded-lg border border-green-200 bg-green-50/70 p-2.5">
                    <p class="text-[10px] font-semibold text-green-700">Total Dana Masuk</p>
                    <p class="mt-0.5 text-sm font-extrabold tabular-nums text-green-900" x-text="formatIDR(reconciliation.grand_total)"></p>
                    <p class="text-[10px] text-green-700/70">online <span x-text="formatIDR(reconciliation.online.total)"></span> + POS <span x-text="formatIDR(reconciliation.pos.total_amount)"></span></p>
                </div>
            </div>
            <p class="mt-2 text-[10px] text-gray-400">Biaya MDR Midtrans adalah <b>estimasi</b> (rate dapat diatur via setting <code>midtrans_mdr_rate</code>) — angka pasti ada di dashboard Midtrans.</p>
        </div>
    </template>

    {{-- Trend + breakdown --}}
    <div class="grid grid-cols-1 gap-3 sm:gap-4 xl:grid-cols-3">
        <div data-scroll-reveal class="card-hover-lift flex min-h-0 flex-col rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4 xl:col-span-2" style="--scroll-reveal-delay:320ms;">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2.5 sm:pb-3">
                <div>
                    <h2 class="text-sm font-bold text-gray-800 sm:text-base">Tren Pendapatan</h2>
                    <p class="text-[11px] text-gray-500 sm:text-xs">Online vs offline per hari</p>
                </div>
                <div class="flex items-center gap-3 text-[10px] font-medium text-gray-600 sm:text-[11px]">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Online</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-fuchsia-500"></span>Offline</span>
                </div>
            </div>
            <div class="relative mt-2 min-h-[260px] flex-1 sm:mt-3 sm:min-h-[300px]">
                <canvas x-ref="chart"></canvas>
                <div x-show="loading" class="absolute inset-0 flex items-center justify-center text-sm text-gray-400">Memuat grafik...</div>
            </div>
        </div>

        <div data-scroll-reveal class="card-hover-lift flex min-h-0 flex-col rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4" style="--scroll-reveal-delay:380ms;">
            <div class="border-b border-gray-100 pb-2.5 sm:pb-3">
                <h2 class="text-sm font-bold text-gray-800 sm:text-base">Rincian Pendapatan</h2>
                <p class="text-[11px] text-gray-500 sm:text-xs">Offline per metode & kasir</p>
            </div>
            <div class="mt-2 rounded-lg border border-amber-100 bg-amber-50/60 p-2.5 sm:mt-3">
                <div class="flex items-center justify-between gap-2"><p class="text-xs font-semibold text-amber-800">Online (Reservasi)</p><p class="text-sm font-bold tabular-nums text-amber-900" x-text="formatIDR(summary.online_revenue)"></p></div>
            </div>
            <div class="mt-2 flex min-h-0 flex-1 flex-col rounded-lg border border-gray-100 bg-gray-50/50 p-2.5 sm:mt-3">
                <div class="flex items-center justify-between gap-2"><p class="text-xs font-semibold text-gray-800">Offline (POS/Kasir)</p><p class="text-sm font-bold tabular-nums text-fuchsia-700" x-text="formatIDR(summary.offline_revenue)"></p></div>
                <div class="mt-2 grid grid-cols-3 gap-1.5 text-[10px] sm:text-[11px]">
                    <template x-for="key in ['cash','qris','transfer']" :key="key">
                        <div class="rounded-md border bg-white p-1.5 sm:p-2" :class="key==='cash'?'border-green-100':(key==='qris'?'border-blue-100':'border-indigo-100')">
                            <p class="font-medium" :class="key==='cash'?'text-green-700':(key==='qris'?'text-blue-700':'text-indigo-700')" x-text="key==='cash'?'Tunai':(key==='qris'?'QRIS':'Transfer')"></p>
                            <p class="mt-0.5 font-bold tabular-nums text-gray-900" x-text="formatIDR(methodMap[key]?.total_amount || 0)"></p>
                            <p class="text-[10px] text-gray-400"><span x-text="methodMap[key]?.transactions || 0"></span> trx</p>
                        </div>
                    </template>
                </div>
                <div class="mt-2 min-h-0 flex-1 overflow-auto">
                    <table class="w-full text-left text-[11px] sm:text-xs">
                        <thead class="sticky top-0 bg-gray-50 text-gray-500"><tr class="border-b border-gray-200"><th class="py-1.5 pr-2 font-semibold">Kasir</th><th class="py-1.5 pr-2 text-right font-semibold">Trx</th><th class="py-1.5 text-right font-semibold">Pendapatan</th></tr></thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            <template x-if="!cashiers.length"><tr><td colspan="3" class="py-2 text-gray-400">Belum ada transaksi offline.</td></tr></template>
                            <template x-for="c in cashiers" :key="c.user_id">
                                <tr>
                                    <td class="py-1.5 pr-2 font-medium text-gray-800"><span x-text="c.name"></span> <span class="text-gray-400" x-text="c.role ? '('+c.role+')' : ''"></span></td>
                                    <td class="py-1.5 pr-2 text-right tabular-nums" x-text="(c.transactions||0).toLocaleString('id-ID')"></td>
                                    <td class="py-1.5 text-right font-semibold tabular-nums text-fuchsia-700" x-text="formatIDR(c.total_amount)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Transactions table --}}
    <div id="printable" data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" style="--scroll-reveal-delay:440ms;">
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 sm:px-5">
            <div>
                <h2 class="text-sm font-bold text-gray-800 sm:text-base">Transaksi Terpadu</h2>
                <p class="text-[11px] text-gray-500 sm:text-xs">Periode <span x-text="from"></span> s/d <span x-text="to"></span> · Online + POS</p>
            </div>
            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600" x-text="filteredTransactions.length + ' baris'"></span>
        </div>

        <div x-show="loading" x-cloak class="flex items-center justify-center gap-3 py-14 text-gray-400">
            <svg class="h-6 w-6 animate-spin text-green-700" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
            Memuat laporan...
        </div>
        <div x-show="!loading && filteredTransactions.length === 0" x-cloak class="py-14 text-center text-gray-400"><div class="mb-2"><x-icon name="inbox" class="w-10 h-10 mx-auto" /></div>Tidak ada transaksi yang cocok dengan pencarian dalam periode ini.</div>

        <div tabindex="0" role="region" aria-label="Tabel transaksi" x-show="!loading && filteredTransactions.length > 0" x-cloak class="overflow-x-auto">
            <table class="rtable w-full text-sm min-w-270">
                <thead>
                    <tr class="border-b bg-gray-50/60 text-left text-xs font-semibold text-gray-500">
                        <th class="py-2.5 pl-4 sm:pl-5 pr-4 font-semibold">Tanggal</th>
                        <th class="py-2.5 pr-4 font-semibold">Sumber</th>
                        <th class="py-2.5 pr-4 font-semibold">ID Transaksi / Referensi</th>
                        <th class="py-2.5 pr-4 font-semibold">Pelanggan/Kasir</th>
                        <th class="py-2.5 pr-4 font-semibold">Deskripsi</th>
                        <th class="py-2.5 pr-4 font-semibold">Jenis / Metode</th>
                        <th class="py-2.5 pr-4 font-semibold">Status</th>
                        <th class="py-2.5 pr-4 sm:pr-5 text-right font-semibold">Jumlah</th>
                        <th class="py-2.5 pr-4 font-semibold print:hidden">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="(t, i) in filteredTransactions" :key="i">
                        <tr class="hover:bg-gray-50">
                            <td data-label="Tanggal" class="whitespace-nowrap py-2.5 pl-4 sm:pl-5 pr-4 text-gray-600" x-text="formatDate(t.date)"></td>
                            <td data-label="Sumber" class="py-2.5 pr-4"><span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold" :class="t.source === 'online' ? 'bg-amber-100 text-amber-800' : 'bg-fuchsia-100 text-fuchsia-800'" x-text="t.source === 'online' ? 'ONLINE' : 'POS'"></span></td>
                            <td data-label="ID Transaksi / Referensi" class="py-2.5 pr-4 font-mono text-xs font-semibold text-gray-700">
                                <div x-text="t.transaction_number || t.reference"></div>
                                <div class="mt-0.5 break-all text-[10px] font-normal text-gray-400" x-show="t.source === 'online'" x-text="'Order: ' + t.reference"></div>
                                <div class="mt-0.5 break-all text-[10px] font-normal text-gray-400" x-show="t.gateway_transaction_number" x-text="'Gateway: ' + t.gateway_transaction_number"></div>
                                <div class="mt-0.5 break-all text-[10px] font-normal text-gray-400" x-show="t.provider_ref" x-text="'Ref: ' + t.provider_ref"></div>
                            </td>
                            <td data-label="Pelanggan/Kasir" class="py-2.5 pr-4 text-gray-700" x-text="t.customer ?? '-'"></td>
                            <td data-label="Deskripsi" class="max-w-56 truncate py-2.5 pr-4 text-gray-500" :title="t.description" x-text="t.description ?? '-'"></td>
                            <td data-label="Jenis / Metode" class="py-2.5 pr-4">
                                <div class="mb-1 text-[10px] font-semibold text-gray-500" x-text="t.source === 'online' ? 'Reservasi Online' : 'Kasir POS'"></div>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="methodBadge(t.method)" x-text="methodLabel(t.method)"></span>
                                <div class="mt-0.5 text-[10px] text-gray-400" x-show="t.payment_type" x-text="'Tipe: ' + t.payment_type"></div>
                            </td>
                            <td data-label="Status" class="py-2.5 pr-4">
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-bold text-green-800" x-text="t.payment_status || 'paid'"></span>
                            </td>
                            <td data-label="Jumlah" class="whitespace-nowrap py-2.5 pr-4 sm:pr-5 text-right font-semibold tabular-nums text-gray-800" x-text="formatIDR(t.amount)"></td>
                            <td data-label="Aksi" class="py-2.5 pr-4 print:hidden">
                                <button type="button" x-show="t.can_void" @click="voidTransaction(t)" :disabled="voidingReference === (t.transaction_number || t.reference)"
                                        class="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50 disabled:opacity-50"
                                        title="Batalkan transaksi dan pulihkan dampaknya">Batalkan</button>
                                <span x-show="!t.can_void && t.source === 'online'" class="text-[10px] text-gray-400">Refund via gateway</span>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-gray-200 bg-gray-50 font-extrabold">
                        <td colspan="7" class="py-3 pl-4 sm:pl-5 pr-4 text-right text-xs text-gray-500">Total Periode</td>
                        <td class="py-3 pr-4 sm:pr-5 text-right text-base tabular-nums text-green-800" x-text="formatIDR(summary.total_revenue)"></td>
                        <td class="print:hidden"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    body * { visibility: hidden; }
    #printable, #printable * { visibility: visible; }
    #printable { position: absolute; top: 0; left: 0; right: 0; border: none; box-shadow: none; }
    aside, header, .print\\:hidden { display: none !important; }
    table { font-size: 11px; }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
function thirtyDaysAgoJakarta() {
    const date = new Date(`${todayJakarta()}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() - 29);
    return jakartaDate(date);
}

function reportsPage() {
    return {
        from: thirtyDaysAgoJakarta(),
        to: todayJakarta(),
        summary: {},
        transactions: [],
        reconciliation: null,
        searchQuery: '',
        daily: { labels: [], online_revenue: [], offline_revenue: [] },
        methodMap: { cash: { total_amount: 0, transactions: 0 }, qris: { total_amount: 0, transactions: 0 }, transfer: { total_amount: 0, transactions: 0 } },
        cashiers: [],
        loading: true,
        chart: null,
        voidingReference: '',
        refreshTimer: null,

        init() {
            this.load();
            this.refreshTimer = setInterval(() => {
                if (!document.hidden) this.load(false);
            }, 15000);
        },

        get filteredTransactions() {
            const query = this.searchQuery.trim().toLocaleLowerCase('id-ID');
            if (!query) return this.transactions;

            return this.transactions.filter((transaction) => [
                transaction.transaction_number,
                transaction.gateway_transaction_number,
                transaction.provider_ref,
                transaction.reference,
                transaction.customer,
                transaction.description,
                transaction.method,
                transaction.payment_type,
                transaction.payment_status,
                transaction.source,
            ].filter(Boolean).join(' ').toLocaleLowerCase('id-ID').includes(query));
        },

        async load(showLoading = true) {
            if (showLoading) this.loading = true;
            try {
                const res = await fetch(`/api/admin/reports?from=${this.from}&to=${this.to}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.summary = data.summary || {};
                this.reconciliation = data.reconciliation || null;
                this.transactions = data.transactions || [];
                this.daily = data.daily || { labels: [], online_revenue: [], offline_revenue: [] };
                const methods = Array.isArray(data.offline_by_method) ? data.offline_by_method : [];
                const map = { cash: { total_amount: 0, transactions: 0 }, qris: { total_amount: 0, transactions: 0 }, transfer: { total_amount: 0, transactions: 0 } };
                methods.forEach((m) => { map[m.method] = m; });
                this.methodMap = map;
                this.cashiers = Array.isArray(data.offline_by_cashier) ? data.offline_by_cashier : [];
                this.$nextTick(() => this.renderChart());
            } catch (e) {
                this.summary = {}; this.transactions = []; this.cashiers = [];
            } finally {
                this.loading = false;
            }
        },

        renderChart() {
            const canvas = this.$refs.chart;
            if (!canvas) return;
            if (this.chart) { this.chart.destroy(); this.chart = null; }
            const labels = this.daily.labels || [];
            const ctx = canvas.getContext('2d');
            this.chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Online', data: this.daily.online_revenue || [], borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.08)', tension: 0.35, fill: true, pointRadius: 2, pointHoverRadius: 4 },
                        { label: 'Offline', data: this.daily.offline_revenue || [], borderColor: '#d946ef', backgroundColor: 'rgba(217,70,239,0.08)', tension: 0.35, fill: true, pointRadius: 2, pointHoverRadius: 4 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 900, easing: 'easeOutQuart' },
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false }, tooltip: { backgroundColor: '#111827', titleColor: '#f9fafb', bodyColor: '#e5e7eb', padding: 10, cornerRadius: 8 } },
                    scales: {
                        x: { ticks: { color: '#6b7280', font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 10 }, grid: { color: 'rgba(17,24,39,0.06)' } },
                        y: { beginAtZero: true, ticks: { color: '#6b7280', font: { size: 10 }, callback: (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID') }, grid: { color: 'rgba(17,24,39,0.06)' } },
                    },
                },
            });
            let offset = 0;
            const flow = () => {
                if (!this.chart) return;
                offset -= 0.6;
                this.chart.data.datasets.forEach((d) => { d.borderDash = [6, 4]; d.borderDashOffset = offset; });
                this.chart.update('none');
                requestAnimationFrame(flow);
            };
            requestAnimationFrame(flow);
        },

        setDate(period) {
            if (period === 'all') {
                this.from = '2000-01-01';
                this.to = todayJakarta();
                this.load();
                return;
            }
            if (period === '30days') {
                this.from = thirtyDaysAgoJakarta();
                this.to = todayJakarta();
                this.load();
                return;
            }

            const today = new Date();
            const from = new Date(today);
            const to = new Date(today);
            if (period === 'today') {
                // today
            } else if (period === 'week') {
                const day = today.getDay() || 7;
                from.setDate(today.getDate() - day + 1);
                to.setDate(from.getDate() + 6);
            } else if (period === 'month') {
                from.setDate(1);
                to.setMonth(today.getMonth() + 1, 0);
            }
            this.from = jakartaDate(from);
            this.to = jakartaDate(to);
            this.load();
        },

        formatIDR(value) { return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID'); },
        formatDate(iso) { if (!iso) return '-'; return new Date(iso + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); },
        methodLabel(m) { const map = { cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer', manual_transfer: 'Transfer', gopay: 'GoPay', shopeepay: 'ShopeePay', bank_transfer: 'VA', echannel: 'VA', bca_va: 'BCA VA', bni_va: 'BNI VA', bri_va: 'BRI VA', permata_va: 'Permata VA', other_qris: 'QRIS' }; return map[m] ?? (m ? String(m).replace(/_/g,' ').toUpperCase() : '-'); },
        methodBadge(m) { return { cash: 'bg-green-100 text-green-800', qris: 'bg-blue-100 text-blue-800', transfer: 'bg-indigo-100 text-indigo-800' }[m] ?? 'bg-gray-100 text-gray-600'; },

        async voidTransaction(transaction) {
            const transactionNumber = transaction.transaction_number || transaction.reference;
            const reason = window.prompt(`Alasan membatalkan transaksi ${transactionNumber}:`);
            if (reason === null) return;
            if (!reason.trim()) {
                window.alert('Alasan pembatalan wajib diisi.');
                return;
            }
            if (!window.confirm(`Batalkan ${transactionNumber}? Nilai transaksi akan dikeluarkan dari laporan pendapatan, data audit tetap tersimpan, dan stok/reservasi terkait dipulihkan. Pengembalian uang tunai/QRIS/transfer ke pembeli tetap perlu dilakukan secara terpisah.`)) return;

            this.voidingReference = transactionNumber;
            try {
                const response = await fetch(`/api/admin/transactions/${transaction.source}/${encodeURIComponent(transactionNumber)}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify({ reason: reason.trim() }),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    window.alert(data.message || 'Transaksi tidak dapat dibatalkan.');
                    return;
                }
                window.alert(data.message || 'Transaksi berhasil dibatalkan.');
                await this.load();
            } catch (error) {
                window.alert('Gagal menghubungi server. Periksa koneksi lalu coba lagi.');
            } finally {
                this.voidingReference = '';
            }
        },

        exportCsv() {
            const header = ['Tanggal', 'Sumber', 'ID Transaksi', 'Referensi', 'Pelanggan/Kasir', 'Deskripsi', 'Jenis', 'Metode', 'Status', 'Jumlah'];
            const rows = this.filteredTransactions.map(t => [t.date, t.source === 'online' ? 'ONLINE' : 'POS', t.transaction_number ?? '', t.reference, (t.customer ?? '').replace(/;/g, ','), (t.description ?? '').replace(/;/g, ','), t.payment_type ?? t.source, t.method, t.payment_status ?? 'paid', t.amount]);
            const csv = [header, ...rows].map(row => row.join(';')).join('\n');
            const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = `sireteduh-laporan-${this.from}-${this.to}.csv`; a.click();
            URL.revokeObjectURL(url);
        },
        printReport() { window.print(); },
    };
}
</script>
@endsection
