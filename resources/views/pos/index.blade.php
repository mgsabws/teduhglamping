@extends('layouts.app')

@section('title', 'Kasir — SIRESTEDUH')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
            .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
            @media print {
                @page { size: 58mm auto; margin: 0; }
                html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; }
                body * { visibility: hidden !important; }
                #struk-print, #struk-print * { visibility: visible !important; }
                #struk-print {
                    position: absolute !important;
                    left: 0 !important;
                    top: 0 !important;
                    width: 58mm !important;
                    max-width: 58mm !important;
                    padding: 2mm !important;
                    font-size: 10px !important;
                    line-height: 1.3 !important;
                    max-height: none !important;
                    overflow: visible !important;
                    margin: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    border: 0 !important;
                }
            }
    </style>
@endpush

@section('content')
<div class="flex min-h-screen bg-gray-100" x-data="posKasir()" x-init="init()">
    {{-- Loket (tanpa sidebar) --}}
    <div class="flex-1 flex flex-col min-h-screen w-full min-w-0 overflow-x-hidden">
        <header class="sticky top-0 z-20">
            <div class="navbar-shimmer h-[3px] {{ ($foodOnly ?? false) ? 'bg-gradient-to-r from-amber-400 via-orange-300 to-amber-400' : 'bg-gradient-to-r from-lime-400 via-emerald-300 to-teal-400' }}"></div>
            <div class="bg-white shadow-sm px-2.5 sm:px-6 py-1.5 sm:py-3 flex items-center justify-between gap-2">
                <a href="{{ url(($foodOnly ?? false) ? '/kasir-makanan' : '/pos') }}" class="group flex items-center gap-2 sm:gap-3 min-w-0">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 {{ ($foodOnly ?? false) ? 'bg-amber-800' : 'bg-green-800' }} rounded-xl flex items-center justify-center text-white shrink-0">
                            @if($foodOnly ?? false)
                                <x-icon name="coffee" class="w-5 h-5" />
                            @else
                                <x-icon name="tent" class="w-5 h-5" />
                            @endif
                        </div>
                    <div class="min-w-0">
                        <h1 class="font-extrabold text-gray-800 text-[13px] sm:text-base leading-tight truncate">SIRESTEDUH{{ ($foodOnly ?? false) ? ' · Kasir Makanan' : '' }}</h1>
                        <p class="hidden sm:block text-[10px] sm:text-xs text-gray-400 truncate">{{ ($foodOnly ?? false) ? 'Khusus penjualan makanan' : 'BUMDes Wisata Teduh' }}</p>
                    </div>
                </a>
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <span class="hidden sm:inline text-[11px] sm:text-xs text-gray-400" x-text="today"></span>
                    <span class="hidden md:inline-flex items-center gap-1.5 text-[10px] sm:text-xs font-semibold text-gray-600 pl-2 border-l border-gray-200">
                        <span class="w-6 h-6 rounded-full bg-green-700 text-white flex items-center justify-center text-[10px] font-bold">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        {{ auth()->user()->name }}
                    </span>
                    {{-- Notifikasi pesanan yang perlu disiapkan (dari verifikasi pembayaran) --}}
                    <button type="button" @click="notifOpen = !notifOpen" @click.outside="notifOpen = false"
                            class="relative inline-flex items-center justify-center w-9 h-9 rounded-xl text-green-700 hover:bg-green-50 active:scale-95 transition"
                            aria-label="Notifikasi pesanan">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span x-show="notifCount > 0" x-cloak class="absolute -top-0.5 -right-0.5 flex items-center justify-center">
                            <span class="absolute inline-flex h-5 w-5 animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative bg-green-600 text-white text-[10px] font-bold rounded-full min-w-5 h-5 px-1 flex items-center justify-center ring-2 ring-white" x-text="notifCount > 99 ? '99+' : notifCount"></span>
                        </span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Banner sukses scan: konfirmasi produk + harga untuk kasir (auto-hide 3 dtk) --}}
        <div x-show="scanInfo" x-cloak role="status"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed top-20 left-1/2 z-50 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 rounded-xl border border-emerald-300 bg-emerald-50/95 px-4 py-2.5 shadow-lg backdrop-blur">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm text-white">✓</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-bold text-emerald-900" x-text="scanInfo?.name"></p>
                    <p class="text-[11px] font-semibold tabular-nums text-emerald-700">
                        <span x-text="scanInfo?.priceText"></span> · di keranjang <span x-text="scanInfo?.qty"></span>
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-col flex-1 min-h-0">
            {{-- ============ LEFT: product grid ============ --}}
            <div class="flex-1 p-2 sm:p-5 overflow-y-auto overflow-x-hidden">
                {{-- Ringkasan hari ini --}}
                <section class="mb-3 grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div class="rounded-xl border border-green-200 bg-green-50/70 p-2 sm:p-3 shadow-sm min-w-0">
                        <p class="text-[9px] sm:text-[10px] font-semibold text-green-700 leading-tight">Omzet Hari Ini</p>
                        <p class="mt-0.5 text-[12px] sm:text-sm lg:text-base font-extrabold tabular-nums text-green-900 leading-tight truncate" x-text="formatIDR(todaySummary.total_amount)">Rp 0</p>
                        <p class="text-[9px] sm:text-[10px] text-green-700/80 truncate"><span x-text="todaySummary.total_transactions || 0">0</span> trx</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-2 sm:p-3 shadow-sm min-w-0">
                        <p class="text-[9px] sm:text-[10px] font-semibold text-gray-600 leading-tight">Tunai</p>
                        <p class="mt-0.5 text-[12px] sm:text-sm lg:text-base font-bold tabular-nums text-gray-900 leading-tight truncate" x-text="formatIDR(todaySummary.cash?.total)">Rp 0</p>
                        <p class="text-[9px] sm:text-[10px] text-gray-400 truncate"><span x-text="todaySummary.cash?.count || 0">0</span> trx</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-2 sm:p-3 shadow-sm min-w-0">
                        <p class="text-[9px] sm:text-[10px] font-semibold text-blue-700 leading-tight">QRIS</p>
                        <p class="mt-0.5 text-[12px] sm:text-sm lg:text-base font-bold tabular-nums text-gray-900 leading-tight truncate" x-text="formatIDR(todaySummary.qris?.total)">Rp 0</p>
                        <p class="text-[9px] sm:text-[10px] text-gray-400 truncate"><span x-text="todaySummary.qris?.count || 0">0</span> trx</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-2 sm:p-3 shadow-sm min-w-0">
                        <p class="text-[9px] sm:text-[10px] font-semibold text-indigo-700 leading-tight">Transfer</p>
                        <p class="mt-0.5 text-[12px] sm:text-sm lg:text-base font-bold tabular-nums text-gray-900 leading-tight truncate" x-text="formatIDR(todaySummary.transfer?.total)">Rp 0</p>
                        <p class="text-[9px] sm:text-[10px] text-gray-400 truncate"><span x-text="todaySummary.transfer?.count || 0">0</span> trx</p>
                    </div>
                </section>

                {{-- Shift kas (buka/tutup) --}}
                <div x-show="!shift" x-cloak class="mb-2 rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <p class="text-xs font-bold text-amber-800 mb-1.5">💰 Buka Kas — mulai shift dengan modal awal uang di laci</p>
                    <div class="flex gap-2">
                        <input type="number" min="0" x-model.number="openingInput" placeholder="Modal awal (Rp)"
                               class="flex-1 border border-amber-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white">
                        <button type="button" @click="openShift()" :disabled="shiftSaving || openingInput === null || openingInput === ''"
                                class="bg-amber-600 text-white text-sm font-bold px-4 rounded-xl hover:bg-amber-700 disabled:opacity-50">Buka Kas</button>
                    </div>
                    <p x-show="shiftError" x-cloak class="mt-1.5 text-[11px] text-red-600" x-text="shiftError"></p>
                </div>
                <div x-show="shift" x-cloak class="mb-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] sm:text-xs">
                        <span class="font-bold text-emerald-800">🟢 Shift aktif <span x-text="shiftSince"></span></span>
                        <span class="text-gray-600">Modal: <b class="tabular-nums" x-text="formatIDR(shift?.opening_cash || 0)"></b></span>
                        <span class="text-gray-600">Tunai masuk: <b class="tabular-nums" x-text="formatIDR(shift?.cash_sales || 0)"></b></span>
                        <span class="text-gray-600">QRIS: <b class="tabular-nums" x-text="formatIDR(shift?.qris_sales || 0)"></b></span>
                        <span class="text-gray-600">Transfer: <b class="tabular-nums" x-text="formatIDR(shift?.transfer_sales || 0)"></b></span>
                        <span class="text-gray-600">Seharusnya di laci: <b class="tabular-nums text-emerald-800" x-text="formatIDR(shift?.expected_cash || 0)"></b></span>
                        <button type="button" @click="openCloseShift()" class="ml-auto bg-white border border-emerald-300 text-emerald-800 text-[11px] sm:text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-emerald-100 active:scale-95 transition">Tutup Kas</button>
                    </div>
                    <p x-show="shiftError" x-cloak class="mt-1.5 text-[11px] text-red-600" x-text="shiftError"></p>
                </div>

                {{-- Hasil penutupan shift (tampil sebentar setelah tutup kas) --}}
                <div x-show="shiftResult" x-cloak class="mb-2 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-[11px] sm:text-xs font-semibold text-emerald-800" x-text="shiftResult"></div>

                {{-- Search + tabs --}}
                <div class="flex items-center gap-2 mb-2">
                    <div class="relative flex-1 min-w-0">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg></span>
                        <input type="text" x-model="search" placeholder="Cari produk / barcode…"
                               @keydown.enter.prevent="quickBarcodeAdd()"
                               class="w-full border border-gray-200 rounded-xl pl-9 pr-3 py-2 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none bg-white">
                    </div>
                    <button type="button" @click="openScanner()" title="Scan barcode/QR produk"
                            class="shrink-0 inline-flex items-center gap-1.5 bg-green-700 text-white text-xs sm:text-sm font-semibold px-3 py-2 rounded-xl hover:bg-green-800 active:scale-95 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h4M3 4v4M21 4h-4M21 4v4M3 20h4M3 20v-4M21 20h-4M21 20v-4M7 12h10"/></svg>
                        <span class="hidden sm:inline">Scan</span>
                    </button>
                    <button type="button" x-show="holds.length > 0" @click="openHolds()" title="Pesanan yang ditahan"
                            class="shrink-0 inline-flex items-center gap-1 bg-amber-50 border border-amber-300 text-amber-800 text-xs sm:text-sm font-bold px-3 py-2 rounded-xl hover:bg-amber-100 active:scale-95 transition">
                        📌 <span x-text="holds.length"></span>
                    </button>
                </div>
                <div class="flex gap-1.5 overflow-x-auto no-scrollbar pb-1.5 mb-3 text-xs sm:text-sm">
                    <template x-for="tab in tabs" :key="tab.value">
                        <button type="button" @click="activeTab = tab.value"
                                :class="activeTab === tab.value ? 'bg-green-700 text-white shadow' : 'bg-white text-gray-600 border border-gray-200 hover:border-green-500'"
                                class="shrink-0 px-3 py-1.5 sm:py-2 rounded-full font-semibold transition"
                                x-text="tab.label"></button>
                    </template>
                </div>

                {{-- Loading / error / empty states --}}
                <div x-show="loading" x-cloak class="flex items-center gap-3 text-gray-400 py-16 justify-center">
                    <svg class="animate-spin h-6 w-6 text-green-700" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Memuat produk &amp; sewa...</span>
                </div>
                <div x-show="loadError && !loading" x-cloak class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-4 text-sm">
                    <span x-text="loadError"></span>
                    <form x-show="authExpired" method="POST" action="{{ route('logout') }}" class="inline">@csrf
                        <button type="submit" class="underline font-semibold">Masuk ulang</button>
                    </form>
                </div>
                <div x-show="!loading && !loadError && items.length === 0" x-cloak class="text-center text-gray-400 py-16">
                    <div class="mb-2"><x-icon name="package" class="w-10 h-10 mx-auto text-gray-400" /></div>
                    Tidak ada item pada kategori ini.
                </div>

                {{-- Product cards: foto + nama + harga, format grid POS --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-1.5 sm:gap-3">
                    <template x-for="item in items" :key="item.key">
                        <button type="button" @click="addToCart(item)" :disabled="item.stock <= 0 && !(item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula'))"
                                :class="item.stock <= 0 && !(item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula')) ? 'opacity-40 cursor-not-allowed' : 'hover:shadow-lg hover:-translate-y-0.5 cursor-pointer'"
                                class="bg-white rounded-lg sm:rounded-xl border border-gray-100 overflow-hidden text-left transition flex flex-col shadow-sm w-full min-w-0">
                            {{-- Foto / fallback --}}
                            <div class="relative w-full aspect-[4/3] bg-gray-50 overflow-hidden">
                                <template x-if="item.images.length">
                                    <img :src="item.images[0].url" :alt="item.name" class="w-full h-full object-cover outline outline-1 -outline-offset-1 outline-black/10" loading="lazy">
                                </template>
                                <div x-show="!item.images.length" x-cloak class="absolute inset-0 flex items-center justify-center">
                                    <span class="inline-flex" x-html="svgIcon(item.icon, 'w-10 h-10 sm:w-14 sm:h-14 text-emerald-600 opacity-70')"></span>
                                </div>
                                {{-- Badge SEWA/PRODUK --}}
                                <span class="absolute top-1 left-1 sm:top-2 sm:left-2 text-[7px] sm:text-[9px] font-extrabold px-1 sm:px-2 py-0.5 rounded-full shadow"
                                      :class="item.kind === 'unit' ? 'bg-amber-400 text-amber-950' : 'bg-gray-900/80 text-white'"
                                      x-text="item.kind === 'unit' ? 'SEWA' : 'PRODUK'"></span>
                                {{-- Badge stok / paket --}}
                                <span class="absolute top-1 right-1 sm:top-2 sm:right-2 text-[7px] sm:text-[10px] font-bold px-1 sm:px-2 py-0.5 rounded-full shadow max-w-[65%] truncate"
                                      :class="(item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula')) ? 'bg-green-700 text-white' : (item.stock <= 0 ? 'bg-red-600 text-white' : (item.stock <= 3 ? 'bg-orange-500 text-white' : 'bg-white/90 text-gray-700'))"
                                      x-text="(item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula')) ? 'Paket' : (item.stock <= 0 ? 'Habis' : item.stock)"></span>
                            </div>
                            {{-- Nama + harga --}}
                            <div class="p-1.5 sm:p-2.5 flex flex-col flex-1 gap-0.5 min-w-0">
                                <h3 class="text-[10px] sm:text-sm font-semibold text-gray-800 leading-tight line-clamp-2" x-text="item.name"></h3>
                                <p class="text-green-700 font-extrabold text-[11px] sm:text-base tabular-nums mt-auto truncate">
                                    <span x-text="formatIDR(item.price)"></span>
                                    <template x-if="item.weekendActive">
                                        <span class="ml-1 inline-flex items-center gap-0.5 rounded-full bg-amber-100 px-1 sm:px-1.5 py-0.5 text-[7px] sm:text-[9px] font-bold text-amber-700 ring-1 ring-amber-200"
                                              :title="'Harga normal: ' + formatIDR(item.regularPrice)">🌞 weekend</span>
                                    </template>
                                </p>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- ============ Notifikasi pesanan yang perlu disiapkan (modal) ============ --}}
            <div x-show="notifOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" @keydown.escape.window="notifOpen = false">
                <div class="absolute inset-0 bg-black/40" @click="notifOpen = false"></div>
                <div x-show="notifOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0" x-transition:enter-end="opacity-100 translate-y-0"
                     class="relative bg-white w-full sm:max-w-md rounded-xl shadow-2xl max-h-[85vh] sm:max-h-[90vh] overflow-hidden flex flex-col">
                    <div class="flex justify-center pt-1 sm:hidden shrink-0"><div class="w-10 h-1 bg-gray-200 rounded-full"></div></div>
                    <div class="flex items-center justify-between px-4 sm:px-5 py-3 sm:py-4 border-b border-gray-100 shrink-0">
                        <div>
                            <h2 class="font-extrabold text-gray-800 text-sm sm:text-base">Notifikasi Pesanan</h2>
                            <p class="text-[10px] text-gray-400">Produk &amp; produk sewa yang perlu disiapkan</p>
                        </div>
                        <button type="button" @click="notifOpen = false" class="p-1 rounded-full hover:bg-gray-100 text-gray-400 text-xl leading-none" aria-label="Tutup">×</button>
                    </div>

                    <div x-show="notifItems.length === 0 && !notifLoading" x-cloak class="px-4 py-10 text-center text-sm text-gray-400">
                        Tidak ada pesanan yang perlu disiapkan.
                    </div>
                    <div x-show="notifItems.length > 0" x-cloak class="flex-1 overflow-y-auto divide-y divide-gray-100">
                        <template x-for="item in notifItems" :key="item.order_code">
                            <div class="px-4 py-3 hover:bg-green-50/50 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-gray-800" x-text="item.order_code"></p>
                                    <p class="text-[11px] text-gray-400" x-text="item.created_at_human"></p>
                                </div>
                                <div class="mt-1 flex flex-col gap-1">
                                    <template x-for="p in item.products" :key="p.name">
                                        <p class="text-sm font-semibold text-emerald-800" x-text="(p.quantity ? p.quantity + '× ' : '') + p.name"></p>
                                    </template>
                                    <template x-if="item.unit_name">
                                        <p class="text-sm font-semibold text-emerald-800" x-text="item.unit_name"></p>
                                    </template>
                                    <p class="text-[11px] text-gray-500">
                                        Siapkan pada <span class="font-bold text-gray-700" x-text="item.date"></span>
                                        <span x-show="item.time" class="mx-0.5">pukul</span><span class="font-bold text-gray-700" x-show="item.time" x-text="item.time"></span>
                                    </p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <button type="button" @click="markDone(item)"
                                                class="rounded-full bg-green-700 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-green-800 active:scale-95"><span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Selesai</span></button>
                                        <button type="button" @click="markTaken(item)"
                                                class="rounded-full border border-green-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-green-700 transition hover:bg-green-50 active:scale-95"><span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>Pesanan sudah diambil</span></button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ============ Checkout modal ============ --}}
            <div x-show="checkoutOpen" x-cloak @keydown.escape.window="closeCheckout()" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
                <div class="absolute inset-0 bg-black/50" @click="closeCheckout()"></div>
                <div class="relative bg-white w-full max-w-[100vw] sm:w-[92%] sm:max-w-2xl lg:max-w-4xl rounded-xl sm:rounded-xl shadow-2xl max-h-[92vh] print:max-h-none print:overflow-visible sm:max-h-[90vh] overflow-hidden flex flex-col">
                    {{-- Handle bar (mobile) --}}
                    <div class="flex justify-center pt-1 sm:hidden shrink-0"><div class="w-10 h-1 bg-gray-200 rounded-full"></div></div>
                    <div class="flex items-center justify-between px-3 sm:px-5 py-2 sm:py-4 border-b border-gray-100 sticky top-0 bg-white sm:rounded-xl z-10 shrink-0">
                        <div class="min-w-0">
                            <h2 class="font-extrabold text-gray-800 text-sm sm:text-base leading-tight">Rincian Pembayaran</h2>
                            <p class="text-[10px] text-gray-400 leading-tight"><span x-text="cartCount"></span> item · <span x-text="cart.length"></span> jenis</p>
                        </div>
                        <button @click="closeCheckout()" class="p-1 rounded-full hover:bg-gray-100 text-gray-400 text-xl leading-none shrink-0" aria-label="Tutup">×</button>
                    </div>

                    {{-- Isi tengah: single scroll di <lg, split scroll di lg --}}
                    <div class="flex flex-col lg:flex-row items-stretch min-h-0 flex-1 overflow-y-auto lg:overflow-hidden">
                        <div class="w-full min-w-0 px-2.5 sm:px-5 py-2 sm:py-4 space-y-2 sm:space-y-3 lg:flex-1 lg:flex-[1.1] lg:overflow-y-auto lg:min-h-0">
                            {{-- Pencarian produk untuk ditambah (langsung di dalam Rincian) --}}
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg></span>
                                <input type="text" x-model="modalSearch" placeholder="Tambah produk..."
                                       class="w-full border border-gray-200 rounded-xl pl-9 pr-8 py-2 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none bg-gray-50">
                                <button type="button" x-show="modalSearch" @click="modalSearch = ''"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-base leading-none" aria-label="Hapus pencarian">×</button>
                            </div>

                            {{-- Hasil pencarian (quick-add) --}}
                            <div x-show="addableItems.length > 0" x-cloak class="border border-green-100 rounded-xl divide-y divide-gray-100">
                                <template x-for="item in addableItems" :key="item.key">
                                    <div class="flex items-center gap-2 px-2 py-1.5 hover:bg-green-50 transition">
                                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg overflow-hidden bg-gray-100 shrink-0 border border-gray-100">
                                            <template x-if="item.images?.length">
                                                <img :src="item.images[0].url" :alt="item.name" class="w-full h-full object-cover outline outline-1 -outline-offset-1 outline-black/10">
                                            </template>
                                            <div x-show="!item.images?.length" x-cloak class="w-full h-full flex items-center justify-center" x-html="svgIcon(item.icon, 'w-6 h-6 sm:w-7 sm:h-7 text-emerald-600 opacity-70')"></div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-[11px] sm:text-xs font-semibold text-gray-800 leading-snug truncate" x-text="item.name"></p>
                                            <p class="text-[10px] text-gray-400">Sisa <span x-text="item.stock"></span> · <span class="font-bold tabular-nums text-green-800" x-text="formatIDR(item.price)"></span></p>
                                        </div>
                                        <button type="button" @click="addToCart(item)" :disabled="item.stock <= 0 && !(item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula'))"
                                                :class="item.stock <= 0 && !(item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula')) ? 'bg-gray-100 text-gray-300 cursor-not-allowed' : 'bg-green-700 text-white hover:bg-green-800'"
                                                class="shrink-0 rounded-lg px-2.5 py-1 text-[11px] sm:text-xs font-extrabold transition">+</button>
                                    </div>
                                </template>
                            </div>
                            <p x-show="modalSearch.trim() && addableItems.length === 0" x-cloak
                               class="text-center text-xs text-gray-400 py-1.5">Produk tidak ditemukan.</p>

                            {{-- Item (full keranjang) - kartu ringkas responsif/portrait --}}
                            <ul class="space-y-2 max-h-48 sm:max-h-60 lg:max-h-none overflow-y-auto overscroll-contain lg:overflow-visible pr-0.5">
                                <template x-for="item in cart" :key="item.key">
                                    <li class="rounded-xl border border-gray-100 bg-white p-2 sm:p-2.5 shadow-sm">
                                        <div class="flex items-start gap-2 sm:gap-2.5">
                                            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-lg overflow-hidden bg-gray-50 shrink-0 border border-gray-100">
                                                <template x-if="item.images?.length">
                                                    <img :src="item.images[0].url" :alt="item.name" class="w-full h-full object-cover outline outline-1 -outline-offset-1 outline-black/10">
                                                </template>
                                                <div x-show="!item.images?.length" x-cloak class="w-full h-full flex items-center justify-center" x-html="svgIcon(item.icon, 'w-7 h-7 sm:w-8 sm:h-8 text-emerald-600 opacity-70')"></div>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs sm:text-sm font-semibold text-gray-800 leading-snug line-clamp-2" x-text="item.name"></p>
                                                <p class="text-[11px] sm:text-xs text-gray-500 tabular-nums mt-0.5" x-text="formatIDR(item.price) + ' / item'"></p>
                                                <p x-show="item.schedule_label" x-cloak class="text-[10px] text-amber-700 font-semibold mt-0.5" x-text="item.schedule_label"></p>
                                                <p class="text-xs sm:text-sm font-extrabold text-green-800 tabular-nums mt-1">Subtotal: <span x-text="formatIDR(item.price * item.qty)"></span></p>
                                            </div>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between gap-2">
                                            <div class="flex items-center border border-gray-200 rounded-lg bg-gray-50">
                                                <button type="button" class="w-9 h-9 sm:w-8 sm:h-8 flex items-center justify-center text-gray-600 hover:text-green-700 text-lg leading-none" @click="decQty(item)" aria-label="Kurangi">−</button>
                                                <span class="w-8 text-center text-sm font-bold" x-text="item.qty"></span>
                                                <button type="button" class="w-9 h-9 sm:w-8 sm:h-8 flex items-center justify-center text-gray-600 hover:text-green-700 text-lg leading-none" @click="incQty(item)" aria-label="Tambah">+</button>
                                            </div>
                                            <button type="button" @click="removeItem(item)" class="h-9 px-3 rounded-lg border border-red-100 bg-red-50 text-red-600 text-xs font-semibold hover:bg-red-100 transition shrink-0" aria-label="Hapus item">Hapus</button>
                                        </div>
                                    </li>
                                </template>
                                <li x-show="cart.length === 0" x-cloak class="py-6 text-center list-none">
                                    <p class="text-sm text-gray-400">Keranjang kosong.</p>
                                </li>
                            </ul>

                            {{-- Checkout error --}}
                            <div x-show="checkoutError" x-cloak class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="checkoutError"></div>
                        </div>

                        {{-- Panel pembayaran & kalkulator --}}
                        <aside class="flex w-full lg:w-80 xl:w-96 border-t lg:border-t-0 lg:border-l border-gray-100 bg-slate-50 flex-col p-2 sm:p-4 gap-2 sm:gap-3 shrink-0 lg:overflow-y-auto lg:min-h-0">
                            {{-- Metode + Total ringkas --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2 items-stretch">
                                <div>
                                    <p class="text-[9px] sm:text-[10px] font-bold text-gray-500 mb-1">Metode</p>
                                    <div class="grid grid-cols-3 gap-1.5">
                                        <template x-for="method in paymentMethods" :key="method.value">
                                            <button type="button" @click="paymentMethod = method.value"
                                                    :class="paymentMethod === method.value ? 'border-green-600 bg-green-50 text-green-800 ring-1 ring-green-500' : 'border-gray-200 text-gray-600 hover:border-green-400 bg-white'"
                                                    class="border rounded-lg py-2 sm:py-1.5 font-semibold transition text-center">
                                                <span class="block leading-none" x-html="svgIcon(method.icon, 'w-5 h-5 mx-auto')"></span>
                                                <span class="text-[10px] sm:text-[9px]" x-text="method.label"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <div class="bg-white border border-gray-100 rounded-lg px-3 py-2 flex items-center justify-between gap-2 lg:block lg:text-right">
                                    <p class="text-[10px] font-semibold text-gray-500">Total</p>
                                    <p class="text-base sm:text-lg lg:text-xl font-extrabold text-green-800 tabular-nums leading-tight truncate" x-text="formatIDR(total)"></p>
                                </div>
                            </div>

                            {{-- Diskon (negosiasi/member) — mode Rupiah atau persentase --}}
                            <div class="bg-white border border-gray-100 rounded-lg px-3 py-2 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[10px] font-semibold text-gray-500">Diskon (opsional)</p>
                                    <p class="text-[10px] text-gray-400 tabular-nums">Subtotal <span x-text="formatIDR(subtotal)"></span></p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <div class="flex shrink-0 rounded-lg border border-gray-200 overflow-hidden">
                                        <button type="button" @click="discountMode = 'rp'"
                                                :class="discountMode === 'rp' ? 'bg-green-700 text-white' : 'bg-white text-gray-500'"
                                                class="px-2.5 py-1.5 text-[11px] font-bold transition">Rp</button>
                                        <button type="button" @click="discountMode = 'pct'"
                                                :class="discountMode === 'pct' ? 'bg-green-700 text-white' : 'bg-white text-gray-500'"
                                                class="px-2.5 py-1.5 text-[11px] font-bold transition">%</button>
                                    </div>
                                    <input type="number" min="0" x-show="discountMode === 'rp'" x-model.number="discountInput" placeholder="Rp 0"
                                           class="flex-1 min-w-0 border border-gray-200 rounded-lg px-2.5 py-1.5 text-sm tabular-nums focus:ring-2 focus:ring-green-600 focus:outline-none">
                                    <input type="number" min="0" max="100" x-show="discountMode === 'pct'" x-model.number="discountPct" placeholder="%"
                                           class="flex-1 min-w-0 border border-gray-200 rounded-lg px-2.5 py-1.5 text-sm tabular-nums focus:ring-2 focus:ring-green-600 focus:outline-none">
                                </div>
                                <input type="text" x-model="discountReason" maxlength="255" placeholder="Alasan (wajib jika diskon)"
                                       x-show="discount > 0" x-cloak
                                       class="w-full border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs focus:ring-2 focus:ring-green-600 focus:outline-none">
                                <p x-show="discount > 0 && discountMode === 'pct'" x-cloak class="text-[10px] text-gray-500 tabular-nums">
                                    = − <span x-text="formatIDR(discount)"></span> <span class="text-gray-400">(dibulatkan ke Rupiah)</span>
                                </p>
                                <p x-show="discount > subtotal" x-cloak class="text-[10px] font-semibold text-red-600">Diskon melebihi subtotal — akan ditolak sistem.</p>
                            </div>

                            <template x-if="paymentMethod === 'cash'">
                                <div class="space-y-2">
                                    <div class="grid grid-cols-2 gap-1.5 sm:gap-2">
                                        <div class="bg-white border border-slate-200 rounded-lg px-2.5 py-2 min-w-0">
                                            <p class="text-[9px] text-gray-400r">Diterima</p>
                                            <p class="text-sm sm:text-base font-extrabold text-gray-800 font-mono truncate" x-text="formatIDR(cashTender)"></p>
                                        </div>
                                        <div class="rounded-lg px-2.5 py-2 border min-w-0" :class="kembalian >= 0 ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'">
                                            <p class="text-[9px]r" :class="kembalian >= 0 ? 'text-green-700' : 'text-red-600'">Kembalian</p>
                                            <p class="text-sm sm:text-base font-extrabold font-mono truncate" :class="kembalian >= 0 ? 'text-green-800' : 'text-red-600'" x-text="(kembalian >= 0 ? '' : '− ') + formatIDR(Math.abs(kembalian))"></p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="setExact()" class="flex-1 bg-teal-50 border border-teal-200 rounded-lg py-2.5 text-[11px] font-extrabold text-teal-700">Uang Pas</button>
                                        <button type="button" @click="clearCash()" class="px-3 bg-red-50 border border-red-200 rounded-lg py-2.5 text-[11px] font-extrabold text-red-600">Reset</button>
                                        <button type="button" @click="calcOpen = !calcOpen" class="flex-1 bg-white border border-gray-200 rounded-lg py-2.5 text-[11px] font-bold text-gray-700" x-text="calcOpen ? 'Tutup' : 'Kalkulator'"></button>
                                    </div>

                                    <div x-show="calcOpen" x-cloak class="space-y-2 pt-0.5">
                                        <div class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-3 gap-1.5">
                                            <template x-for="q in quickAmounts" :key="q">
                                                <button type="button" @click="cashInput = String(q)"
                                                        class="bg-white border border-slate-200 rounded-lg py-2.5 text-[11px] font-bold text-gray-700 hover:border-green-500 active:scale-95 transition"
                                                        x-text="'Rp ' + (q/1000) + 'rb'"></button>
                                            </template>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1.5">
                                            <button type="button" @click="pressKey('7')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">7</button>
                                            <button type="button" @click="pressKey('8')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">8</button>
                                            <button type="button" @click="pressKey('9')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">9</button>
                                            <button type="button" @click="backspace()" class="bg-orange-50 rounded-lg py-3 text-sm sm:text-base font-bold text-orange-600 border border-orange-200 active:scale-95">⌫</button>
                                            <button type="button" @click="pressKey('4')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">4</button>
                                            <button type="button" @click="pressKey('5')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">5</button>
                                            <button type="button" @click="pressKey('6')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">6</button>
                                            <button type="button" @click="clearCash()" class="bg-red-50 rounded-lg py-2 text-xs sm:text-sm font-extrabold text-red-600 border border-red-200 active:scale-95">C</button>
                                            <button type="button" @click="pressKey('1')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">1</button>
                                            <button type="button" @click="pressKey('2')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">2</button>
                                            <button type="button" @click="pressKey('3')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">3</button>
                                            <button type="button" @click="setExact()" class="bg-teal-50 rounded-lg py-2 text-[10px] sm:text-[11px] font-extrabold text-teal-700 border border-teal-200 active:scale-95 leading-tight">PAS</button>
                                            <button type="button" @click="pressKey('0')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">0</button>
                                            <button type="button" @click="pressKey('00')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95 col-span-2">00</button>
                                            <button type="button" @click="pressKey('000')" class="bg-white rounded-lg py-3 text-sm sm:text-base font-bold text-gray-800 border border-slate-200 active:scale-95">000</button>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div x-show="paymentMethod === 'qris' && qrisUrl" x-cloak class="flex flex-col items-center justify-center text-center py-2">
                                <img :src="qrisUrl" alt="QRIS SIRESTEDUH"
                                     class="w-40 h-40 sm:w-44 sm:h-44 object-contain rounded-xl border border-gray-200 bg-white p-1.5">
                                <p class="mt-2 text-[11px] font-bold text-gray-700">Scan QRIS ini untuk membayar</p>
                                <p class="text-[10px] text-gray-400">Nominal sesuai total di layar — tidak perlu kembalian.</p>
                            </div>

                            <div x-show="paymentMethod !== 'cash' && !(paymentMethod === 'qris' && qrisUrl)" x-cloak class="flex flex-col items-center justify-center text-center py-3">
                                <div class="mb-1 flex justify-center" x-html="svgIcon(paymentMethods.find(m => m.value === paymentMethod)?.icon ?? 'credit-card', 'w-8 h-8')"></div>
                                <p class="font-bold text-gray-700 text-sm" x-text="paymentMethods.find(m => m.value === paymentMethod)?.label ?? 'Non-Tunai'"></p>
                                <p class="text-[11px] text-gray-400">Tidak perlu kembalian.</p>
                            </div>
                        </aside>
                    </div>

                    {{-- Sticky confirm --}}
                    <div class="sticky bottom-0 bg-white border-t border-gray-100 px-3 sm:px-5 py-2.5 sm:py-4 sm:rounded-xl shrink-0 z-10">
                        <button type="button" @click="checkout()" :disabled="!canCheckout"
                                :class="!canCheckout ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-green-700 text-white hover:bg-green-800 shadow-lg shadow-green-700/20'"
                                class="w-full font-extrabold py-3 sm:py-4 rounded-xl sm:rounded-xl transition flex items-center justify-center gap-2 text-sm sm:text-base">
                            <svg x-show="sending" x-cloak class="animate-spin h-5 w-5" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span x-text="sending ? 'Memproses...' : 'Bayar Sekarang'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ============ Glamping/Aula schedule modal ============ --}}
            <div x-show="scheduleOpen" x-cloak @keydown.escape.window="closeSchedule()" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
                <div class="absolute inset-0 bg-black/50" @click="closeSchedule()"></div>
                <div class="relative bg-white w-full max-w-lg rounded-xl sm:rounded-xl shadow-2xl p-4 sm:p-5 space-y-4 max-h-[92vh] overflow-y-auto overscroll-contain">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-extrabold text-gray-800">Jadwal &amp; Paket Sewa</h3>
                            <p class="text-[11px] text-gray-500" x-text="scheduleItem?.name"></p>
                        </div>
                        <button @click="closeSchedule()" class="text-gray-400 text-2xl leading-none">×</button>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="text-[11px] font-semibold text-gray-500">Paket</label>
                            <select x-model="scheduleForm.package_id" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none">
                                <template x-for="pkg in (scheduleItem?.category === 'aula' ? aulaPackages : glampingPackages)" :key="pkg.id">
                                    <option :value="pkg.id" x-text="pkg.name + ' · ' + pkg.duration_hours + ' jam · ' + formatIDR(pkg.price)"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-gray-500">Nama Tamu (opsional)</label>
                            <input type="text" x-model="scheduleForm.name" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none" placeholder="Walk-in (POS)">
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-gray-500">Tanggal Mulai</label>
                            <input type="date" x-model="scheduleForm.date" :min="todayJakarta()" class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none">
                        </div>
                        <div class="rounded-xl border border-green-100 bg-green-50/70 p-3">
                            <p class="text-[11px] font-semibold text-green-800">Jam Mulai (otomatis)</p>
                            <p class="mt-1 text-sm font-semibold text-green-900" x-text="scheduleForm.date === todayJakarta() ? 'Sekarang (saat cek slot/transaksi)' : '08:00 (otomatis)'"></p>
                            <p class="mt-1 text-[11px] text-green-700">Selesai mengikuti durasi paket sistem; cek slot memperhitungkan tenda/glamping yang masih aktif terisi.</p>
                        </div>
                    </div>
                    <template x-if="selectedGlampingPackage() && scheduleItem?.category === 'glamping' && ((selectedGlampingPackage().includes||[]).length || (selectedGlampingPackage().facilities||[]).length || selectedGlampingPackage().requirements || selectedGlampingPackage().notes)">
                        <div class="text-[11px] bg-green-50 border border-green-100 rounded-lg px-3 py-2 space-y-1 text-gray-700">
                            <p x-show="(selectedGlampingPackage().includes||[]).length"><span class="font-semibold text-green-900">Include:</span> <span x-text="(selectedGlampingPackage().includes||[]).join(', ')"></span></p>
                            <p x-show="(selectedGlampingPackage().facilities||[]).length"><span class="font-semibold text-green-900">Fasilitas:</span> <span x-text="(selectedGlampingPackage().facilities||[]).join(', ')"></span></p>
                            <p x-show="selectedGlampingPackage().requirements"><span class="font-semibold text-green-900">Syarat:</span> <span x-text="selectedGlampingPackage().requirements"></span></p>
                            <p x-show="selectedGlampingPackage().notes"><span class="font-semibold text-green-900">NB:</span> <span x-text="selectedGlampingPackage().notes"></span></p>
                        </div>
                    </template>
                    <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">Glamping/aula dipesan per paket & tanggal. Jam mulai otomatis (hari ini = sekarang), durasi sesuai paket, dan hanya bisa jika ada slot/tenda kosong (glamping dicek dari 6 tenda, yang masih aktif/dipakai terhitung terisi).</p>
                    <div x-show="scheduleError" x-cloak class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="scheduleError"></div>
                    <div class="flex gap-2">
                        <button type="button" @click="closeSchedule()" class="flex-1 border border-gray-200 rounded-xl py-2.5 font-semibold text-gray-600">Batal</button>
                        <button type="button" @click="confirmSchedule()" :disabled="scheduleChecking" class="flex-1 bg-green-700 text-white rounded-xl py-2.5 font-bold hover:bg-green-800 disabled:opacity-50">
                            <span x-text="scheduleChecking ? 'Mengecek slot...' : 'Cek Slot & Tambah'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ============ Modal scan barcode/QR produk ============ --}}
            <div x-show="scanOpen" x-cloak @keydown.escape.window="closeScanner()" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
                <div class="absolute inset-0 bg-black/50" @click="closeScanner()"></div>
                <div class="relative bg-white w-full max-w-sm rounded-xl shadow-2xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-extrabold text-gray-800">Scan Barcode / QR</h3>
                            <p class="text-[11px] text-gray-500">Arahkan kamera ke barcode produk — otomatis masuk keranjang.</p>
                        </div>
                        <button @click="closeScanner()" class="text-gray-400 text-2xl leading-none">×</button>
                    </div>
                    <div id="pos-scanner-reader" class="w-full overflow-hidden rounded-xl bg-black min-h-[220px]"></div>
                    <div x-show="scanError" x-cloak class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="scanError"></div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-500">Atau input manual:</label>
                        <div class="mt-1 flex gap-2">
                            <input type="text" x-model="scanManual" @keydown.enter="submitScanManual()" placeholder="Ketik barcode, lalu Enter"
                                   class="flex-1 border border-gray-200 rounded-xl px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-green-600 focus:outline-none">
                            <button type="button" @click="submitScanManual()" class="bg-green-700 text-white text-sm font-semibold px-3 rounded-xl hover:bg-green-800">OK</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ Modal tutup kas (hitung fisik) ============ --}}
            <div x-show="closeShiftOpen" x-cloak @keydown.escape.window="closeShiftOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
                <div class="absolute inset-0 bg-black/50" @click="closeShiftOpen = false"></div>
                <div class="relative bg-white w-full max-w-sm rounded-xl shadow-2xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-extrabold text-gray-800">Tutup Kas</h3>
                            <p class="text-[11px] text-gray-500">Hitung fisik uang tunai di laci (di luar struk &amp; bon).</p>
                        </div>
                        <button @click="closeShiftOpen = false" class="text-gray-400 text-2xl leading-none">×</button>
                    </div>
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 text-[11px] text-emerald-900 space-y-0.5">
                        <p>Modal awal: <b class="tabular-nums" x-text="formatIDR(shift?.opening_cash || 0)"></b></p>
                        <p>Penjualan tunai sistem: <b class="tabular-nums" x-text="formatIDR(shift?.cash_sales || 0)"></b></p>
                        <p class="text-gray-500">QRIS: <span class="tabular-nums" x-text="formatIDR(shift?.qris_sales || 0)"></span> · Transfer: <span class="tabular-nums" x-text="formatIDR(shift?.transfer_sales || 0)"></span> <span class="text-[9px]">(tidak masuk laci)</span></p>
                        <p>Seharusnya di laci: <b class="tabular-nums" x-text="formatIDR(shift?.expected_cash || 0)"></b></p>
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-500">Uang fisik di laci (Rp)</label>
                        <input type="number" min="0" x-model.number="closingInput" placeholder="Contoh: 250000"
                               class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm font-bold focus:ring-2 focus:ring-green-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-500">Catatan (opsional)</label>
                        <textarea x-model="closingNotes" rows="2" maxlength="500" placeholder="Alasan selisih, serah terima, dll."
                                  class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-green-600 focus:outline-none"></textarea>
                    </div>
                    <p x-show="shiftError" x-cloak class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="shiftError"></p>
                    <div class="flex gap-2">
                        <button type="button" @click="closeShiftOpen = false" class="flex-1 border border-gray-200 rounded-xl py-2.5 font-semibold text-gray-600">Batal</button>
                        <button type="button" @click="closeShift()" :disabled="shiftSaving || closingInput === null || closingInput === ''"
                                class="flex-1 bg-green-700 text-white rounded-xl py-2.5 font-bold hover:bg-green-800 disabled:opacity-50">
                            <span x-text="shiftSaving ? 'Menyimpan…' : 'Tutup Shift'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ============ Modal tahan pesanan (nama pelanggan opsional) ============ --}}
            <div x-show="holdModalOpen" x-cloak @keydown.escape.window="holdModalOpen = false" class="fixed inset-0 z-[60] flex items-center justify-center p-3">
                <div class="absolute inset-0 bg-black/50" @click="holdModalOpen = false"></div>
                <div class="relative bg-white w-full max-w-xs rounded-xl shadow-2xl p-4 space-y-3">
                    <div>
                        <h3 class="font-extrabold text-gray-800 text-sm">⏸ Tahan Pesanan</h3>
                        <p class="text-[11px] text-gray-500"><span x-text="cartCount"></span> item · <span x-text="formatIDR(total)"></span></p>
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold text-gray-500">Nama pelanggan <span class="font-normal text-gray-400">(opsional — mudah diingat)</span></label>
                        <input type="text" x-model="holdCustomerName" maxlength="80" placeholder="Contoh: Budi (Tenda A)"
                               class="mt-1 w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    </div>
                    <p x-show="holdError" x-cloak class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="holdError"></p>
                    <div class="flex gap-2">
                        <button type="button" @click="holdModalOpen = false" class="flex-1 border border-gray-200 rounded-xl py-2.5 font-semibold text-gray-600 text-sm">Batal</button>
                        <button type="button" @click="holdCart()" :disabled="holding"
                                class="flex-1 bg-amber-500 text-white rounded-xl py-2.5 font-bold text-sm hover:bg-amber-600 disabled:opacity-50 transition">
                            <span x-text="holding ? 'Menyimpan…' : '⏸ Tahan'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ============ Modal daftar pesanan ditahan (hold) ============ --}}
            <div x-show="holdsOpen" x-cloak @keydown.escape.window="holdsOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
                <div class="absolute inset-0 bg-black/50" @click="holdsOpen = false"></div>
                <div class="relative bg-white w-full max-w-sm rounded-xl shadow-2xl p-4 sm:p-5 space-y-3 max-h-[85vh] overflow-y-auto overscroll-contain">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-extrabold text-gray-800">📌 Pesanan Ditahan</h3>
                            <p class="text-[11px] text-gray-500">Lanjutkan (stok disegarkan otomatis) atau hapus.</p>
                        </div>
                        <button @click="holdsOpen = false" class="text-gray-400 text-2xl leading-none" aria-label="Tutup">×</button>
                    </div>
                    <div x-show="holds.length === 0" x-cloak class="py-6 text-center text-sm text-gray-400">Belum ada pesanan ditahan.</div>
                    <template x-for="hold in holds" :key="hold.id">
                        <div class="rounded-xl border border-gray-200 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-gray-800 truncate" x-text="hold.note || (hold.item_count + ' jenis item')"></p>
                                    <p class="text-[10px] text-gray-400" x-text="timeAgo(hold.created_at)"></p>
                                </div>
                                <div class="flex gap-1.5 shrink-0">
                                    <button type="button" @click="resumeHold(hold)"
                                            class="bg-green-700 text-white text-[11px] font-bold px-3 py-1.5 rounded-lg hover:bg-green-800 active:scale-95 transition">Lanjutkan</button>
                                    <button type="button" @click="deleteHold(hold)" title="Hapus hold"
                                            class="border border-red-200 text-red-600 text-[11px] font-bold px-2.5 py-1.5 rounded-lg hover:bg-red-50 active:scale-95 transition">🗑</button>
                                </div>
                            </div>
                            <p class="mt-1.5 text-[10px] text-gray-500 truncate" x-text="(hold.items || []).map(i => i.qty + '× ' + i.name).join(', ')"></p>
                        </div>
                    </template>
                    <p x-show="holdError" x-cloak class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="holdError"></p>
                </div>
            </div>

            {{-- ============ Receipt modal ============ --}}
            <div x-show="showReceipt" x-cloak @keydown.escape.window="closeReceipt()" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/60" @click="closeReceipt()"></div>
                <div class="relative w-full max-w-sm max-h-[92vh] overflow-y-auto overscroll-contain rounded-xl shadow-2xl">
                    <div class="bg-green-700 text-white text-center px-6 pt-5 pb-4">
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center text-2xl mx-auto mb-1.5"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
                        <h2 class="text-lg font-extrabold">Transaksi Berhasil</h2>
                        <p class="text-green-100 text-[11px] mt-0.5">Struk tersimpan &middot; siap dicetak</p>
                    </div>

                    {{-- Struk (area yang ikut tercetak) --}}
                    <div id="struk-print" x-show="receipt" class="bg-white text-gray-900 px-5 py-4 font-mono text-[11px] leading-relaxed">
                        <div class="text-center">
                            <p class="text-base font-extraboldst">SIRESTEDUH</p>
                            <p class="text-[10px]">BUMDes Wisata Teduh</p>
                            <p class="text-[10px] mt-1">--- STRUK PENJUALAN ---</p>
                        </div>

                        <div class="mt-3 space-y-0.5 text-[10px]">
                            <div class="flex justify-between gap-2"><span class="text-gray-500 shrink-0">No.</span><span class="font-bold" x-text="'#' + receipt?.id"></span></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500 shrink-0">Tanggal</span><span class="text-right" x-text="formatDate(receipt?.created_at)"></span></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500 shrink-0">Kasir</span><span class="text-right truncate">{{ auth()->user()->name }}</span></div>
                        </div>

                        <div class="border-t border-dashed border-gray-300 my-2.5"></div>

                        <ul class="space-y-1.5">
                            <template x-for="(d, i) in receipt?.details ?? []" :key="i">
                                <li>
                                    <div class="flex justify-between gap-2">
                                        <span class="truncate"><span class="font-bold" x-text="d.quantity + '×'"></span> <span x-text="d.name"></span></span>
                                        <span class="font-bold tabular-nums shrink-0" x-text="formatIDR(d.subtotal)"></span>
                                    </div>
                                    <p class="text-[9px] text-gray-400 pl-4" x-text="'@ ' + formatIDR(Number(d.subtotal) / Math.max(1, d.quantity))"></p>
                                </li>
                            </template>
                        </ul>

                        <div class="border-t border-dashed border-gray-300 my-2.5"></div>

                        <div class="space-y-0.5">
                            <div class="flex justify-between text-gray-500"><span>SUBTOTAL</span><span class="tabular-nums" x-text="formatIDR((receipt?.total_amount ?? 0) + (receipt?.discount_amount ?? 0))"></span></div>
                            <div x-show="receipt?.discount_amount > 0" class="flex justify-between gap-2 text-green-700"><span class="truncate">DISKON <span class="text-[9px]" x-text="receipt?.discount_reason ? '(' + receipt.discount_reason + ')' : ''"></span></span><span class="tabular-nums shrink-0">− <span x-text="formatIDR(receipt?.discount_amount)"></span></span></div>
                            <div class="flex justify-between font-bold"><span>TOTAL</span><span class="tabular-nums" x-text="formatIDR(receipt?.total_amount)"></span></div>
                            <div x-show="receipt?.cash_received != null" class="flex justify-between"><span class="text-gray-500">TUNAI</span><span class="tabular-nums" x-text="formatIDR(receipt?.cash_received)"></span></div>
                            <div x-show="receipt?.change_amount != null" class="flex justify-between"><span class="text-gray-500">KEMBALIAN</span><span class="font-bold tabular-nums" x-text="formatIDR(receipt?.change_amount)"></span></div>
                            <div class="flex justify-between"><span class="text-gray-500">METODE</span><span class="font-bold" x-text="methodLabel(receipt?.payment_method)"></span></div>
                        </div>

                        <div class="border-t border-dashed border-gray-300 my-2.5"></div>
                        <div class="text-center text-[10px] space-y-0.5">
                            <p class="font-bold">Terima kasih atas kunjungan Anda!</p>
                            <p class="text-gray-400">Silakan berkunjung kembali 🌿</p>
                            <p class="text-[8px] text-gray-300">SIRESTEDUH &middot; struk ini bukan bukti pajak</p>
                        </div>
                    </div>

                    <div class="bg-white px-5 pb-5 pt-1 space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="printReceipt()"
                                    class="border-2 border-green-700 text-green-800 font-extrabold py-3 rounded-xl hover:bg-green-50 active:scale-95 transition flex items-center justify-center gap-1.5 text-sm">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                Cetak
                            </button>
                            <button type="button" @click="shareReceipt()"
                                    class="border-2 border-blue-700 text-blue-800 font-extrabold py-3 rounded-xl hover:bg-blue-50 active:scale-95 transition flex items-center justify-center gap-1.5 text-sm">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                Bagikan
                            </button>
                        </div>
                        <p class="text-[10px] text-gray-500 text-center leading-snug">Cetak: pilih printer WiFi/Bluetooth di dialog. Bagikan: kirim teks struk ke aplikasi printer Bluetooth.</p>
                        <button type="button" @click="closeReceipt()"
                                class="w-full bg-green-700 text-white font-extrabold py-3 rounded-xl hover:bg-green-800 active:scale-95 transition text-sm">
                            Selesai
                        </button>
                    </div>
                </div>
            </div>

            {{-- Sticky footer: Rincian — selalu terlihat & di tengah saat keranjang berisi --}}
            <div data-autohide-bar x-show="cart.length > 0" x-cloak
                 class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 backdrop-blur px-3 py-2 sm:py-2.5 flex flex-col items-center justify-center gap-1 text-center shadow-[0_-4px_20px_rgba(0,0,0,0.08)]">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-gray-400 leading-tight">Rincian &middot; <span x-text="cartCount"></span> item<span x-show="discount > 0" class="text-green-600"> · diskon −<span x-text="formatIDR(discount)"></span></span></p>
                    <p class="text-base sm:text-lg font-extrabold text-green-800 leading-tight" x-text="formatIDR(total)"></p>
                </div>
                <div class="flex w-full max-w-md gap-2">
                    <button type="button" @click="openHoldModal()" :disabled="holding"
                            class="shrink-0 border border-amber-300 bg-amber-50 text-amber-800 font-bold text-xs sm:text-sm rounded-xl px-3 sm:px-4 py-3 sm:py-3.5 active:scale-95 transition disabled:opacity-50"
                            title="Tahan keranjang ini, layani pelanggan berikutnya">
                        <span x-text="holding ? '…' : '⏸ Tahan'"></span>
                    </button>
                    <button type="button" @click="openCheckout()"
                            class="flex-1 bg-green-700 hover:bg-green-800 text-white font-extrabold text-sm sm:text-base rounded-xl px-6 py-3 sm:py-3.5 shadow-lg shadow-green-700/20 active:scale-95 transition">
                        Rincian &amp; Bayar
                    </button>
                </div>
            </div>
            {{-- Spacer agar konten tidak tertutup sticky footer --}}
            <div x-show="cart.length > 0" x-cloak class="h-24 sm:h-28 shrink-0"></div>
        </div>
    </div>
</div>

<script>
function posKasir() {
    return {
        products: [],
        units: [],
        cart: [],
        activeTab: 'all',
        search: '',
        paymentMethod: 'cash',
        cashInput: '',
        quickAmounts: [5000, 10000, 20000, 50000, 100000, 200000],
        loading: true,
        loadError: '',
        authExpired: false,
        sending: false,
        checkoutError: '',
        showReceipt: false,
        checkoutOpen: false,
        receipt: null,
        calcOpen: false,
        glampingPackages: [],
        aulaPackages: [],
        scheduleOpen: false,
        scheduleItem: null,
        scanOpen: false,
        scanError: '',
        scanInfo: null,
        scanInfoTimer: null,
        scanManual: '',
        posScanner: null,
        scanHandledAt: 0,
        lastScanCode: '',
        shift: null,
        shiftSaving: false,
        shiftError: '',
        shiftResult: '',
        shiftSince: '',
        openingInput: null,
        closeShiftOpen: false,
        closingInput: null,
        closingNotes: '',
        discountInput: null,
        discountMode: 'rp',
        discountPct: null,
        discountReason: '',
        holds: [],
        holdsOpen: false,
        holding: false,
        holdError: '',
        holdModalOpen: false,
        holdCustomerName: '',
        qrisUrl: '',
        scheduleForm: { package_id: '', date: '', time: '08:00', name: 'Walk-in (POS)' },
        modalSearch: '',
        notifOpen: false,
        notifCount: 0,
        notifItems: [],
        notifLoading: false,
        notifTimer: null,

        todayJakarta() {
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
        },

        nowTimeJakarta() {
            return new Date().toLocaleTimeString('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false });
        },

        autoScheduleTime(date) {
            return date === this.todayJakarta() ? this.nowTimeJakarta() : '08:00';
        },
        scheduleChecking: false,
        scheduleError: '',
        today: new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
        todaySummary: { cash: { count: 0, total: 0 }, qris: { count: 0, total: 0 }, transfer: { count: 0, total: 0 }, total_transactions: 0, total_amount: 0 },
        summaryTimer: null,

        foodOnly: @json($foodOnly ?? false),

        tabs: (() => {
            const base = [{ value: 'all', label: 'Semua' }, { value: 'makanan', label: 'Makanan' }];
            if (@json($foodOnly ?? false)) {
                return [
                    ...base,
                    { value: 'minuman', label: 'Minuman' },
                    { value: 'produk_umkm', label: 'Produk UMKM' },
                ];
            }

            return [
                ...base,
                { value: 'tiket_masuk', label: 'Tiket Masuk' },
                { value: 'minuman', label: 'Minuman' },
                { value: 'produk_umkm', label: 'Produk UMKM' },
                { value: 'souvenir', label: 'Souvenir' },
                { value: 'baju_merchandise', label: 'Baju & Merch' },
                { value: 'sewa', label: 'Sewa Alat' },
            ];
        })(),

        paymentMethods: [
            { value: 'cash', label: 'Tunai', icon: 'banknotes' },
            { value: 'qris', label: 'QRIS', icon: 'device-phone' },
            { value: 'transfer', label: 'Transfer', icon: 'bank' },
        ],

        async loadTodaySummary() {
            try {
                const d = this.todayJakarta();
                const res = await fetch(`/api/pos/riwayat?from=${d}&to=${d}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.todaySummary = data.summary || this.todaySummary;
            } catch (e) {}
        },

        async init() {
            this.authExpired = false;
            await this.loadTodaySummary();
            await this.loadShift();
            await this.loadHolds();
            this.loadQris();
            if (!this.summaryTimer) {
                this.summaryTimer = setInterval(() => {
                    if (!document.hidden) this.loadTodaySummary();
                }, 15000);
            }
            try {
                const [productsRes, unitsRes] = await Promise.all([
                    fetch('/api/pos/products', { headers: { 'Accept': 'application/json' } }),
                    fetch('/api/pos/units', { headers: { 'Accept': 'application/json' } }),
                ]);

                if (productsRes.status === 401 || productsRes.status === 403 || unitsRes.status === 401 || unitsRes.status === 403) {
                    this.loadError = 'Sesi berakhir atau Anda tidak memiliki akses kasir.';
                    this.authExpired = true;
                    this.loading = false;
                    return;
                }

                const productsData = await productsRes.json();
                const unitsData = await unitsRes.json();

                this.products = productsData.data || [];
                this.units = unitsData.data || [];
                this.glampingPackages = unitsData.glamping_packages || this.glampingPackages || [];
                this.aulaPackages = unitsData.aula_packages || this.aulaPackages || [];
            } catch (e) {
                this.loadError = 'Gagal memuat data. Periksa koneksi Anda.';
            } finally {
                this.loading = false;
            }
            this.startNotifPolling();
        },

        async loadNotifications() {
            this.notifLoading = true;
            try {
                const res = await fetch('/api/pos/notifications', { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.notifItems = data.latest || [];
                this.notifCount = this.notifItems.length;
            } catch (e) {}
            finally {
                this.notifLoading = false;
            }
        },

        async markDone(item) {
            try {
                const res = await fetch(`/api/pos/notifications/${item.id}/done`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.notifItems = this.notifItems.filter((n) => n.id !== item.id);
                    this.notifCount = this.notifItems.length;
                }
            } catch (e) {}
        },

        async markTaken(item) {
            try {
                const res = await fetch(`/api/pos/notifications/${item.id}/taken`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.notifItems = this.notifItems.filter((n) => n.id !== item.id);
                    this.notifCount = this.notifItems.length;
                }
            } catch (e) {}
        },

        startNotifPolling() {
            this.stopNotifPolling();
            this.loadNotifications();
            this.notifTimer = setInterval(() => this.loadNotifications(), 10000);
        },

        stopNotifPolling() {
            if (this.notifTimer) {
                clearInterval(this.notifTimer);
                this.notifTimer = null;
            }
        },

        iconFor(item) {
            if (item.kind === 'unit') {
                return { glamping: 'tent', aula: 'building', alat_wisata: 'mountain' }[item.type] ?? 'package';
            }
            return {
                tiket_masuk: 'ticket', makanan: 'utensils', minuman: 'coffee',
                souvenir: 'gift', baju_merchandise: 'shirt', produk_umkm: 'store',
            }[item.category] ?? 'shopping-bag';
        },

        svgIcon(name, size = 'w-5 h-5') {
            const icons = {
                tent: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4L3 20h18L12 4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l3-5 3 5"/>',
                building: '<path stroke-linecap="round" stroke-linejoin="round" d="M6 22V4a1 1 0 011-1h10a1 1 0 011 1v18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 6h4m-4 4h4m-4 4h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 22h20"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 22v-4h4v4"/>',
                mountain: '<path stroke-linecap="round" stroke-linejoin="round" d="M8 3l4 8 5-5 5 15H2L8 3z"/>',
                package: '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
                ticket: '<path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>',
                utensils: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 2v20"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>',
                coffee: '<path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 110 8h-1"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 8h14v9a4 4 0 01-4 4H7a4 4 0 01-4-4V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 2v2m4-2v2m4-2v2"/>',
                gift: '<path stroke-linecap="round" stroke-linejoin="round" d="M20 12v10H4V12"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 7h20v5H2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 22V7"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/>',
                shirt: '<path stroke-linecap="round" stroke-linejoin="round" d="M20.38 3.46 16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.3l.58 3.47a1 1 0 00.99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 002-2V10h2.15a1 1 0 00.99-.84l.58-3.47a2 2 0 00-1.34-2.3z"/>',
                store: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.8-5.4A1 1 0 015.73 3h12.54a1 1 0 01.93.6L21 9"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 9v11a1 1 0 001 1h14a1 1 0 001-1V9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21v-6h6v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 9h18"/>',
                'shopping-bag': '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>',
                banknotes: '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>',
                'device-phone': '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>',
                bank: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 22h18"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 18v-7m4 7v-7m4 7v-7m4 7v-7"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l8 5H4l8-5z"/>',
                'credit-card': '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
            };
            return `<svg class="${size}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${icons[name] || icons['credit-card']}</svg>`;
        },

        // Hari ini Jumat–Minggu (badge harga weekend di kartu produk).
        get isWeekendToday() {
            return [0, 5, 6].includes(new Date().getDay());
        },

        get items() {
            let list = [
                ...this.products.map(p => ({
                    key: 'p-' + p.id, id: p.id, name: p.name, category: p.category,
                    price: Number(p.price), stock: p.stock, kind: 'product', icon: this.iconFor({ kind: 'product', category: p.category }),
                    images: p.images ?? [],
                    regularPrice: Number(p.regular_price ?? p.price),
                    weekendPrice: (p.weekend_price !== null && p.weekend_price !== undefined) ? Number(p.weekend_price) : null,
                    weekendActive: (p.weekend_price !== null && p.weekend_price !== undefined)
                        && Number(p.weekend_price) !== Number(p.price)
                        && this.isWeekendToday,
                })),
            ];

            if (!this.foodOnly) {
                list.push(...this.units.map(u => ({
                    key: 'u-' + u.id, id: u.id, name: 'Sewa: ' + u.name, category: u.type,
                    price: Number(u.price), stock: u.stock, kind: 'unit', icon: this.iconFor({ kind: 'unit', type: u.type }),
                    images: u.images ?? [],
                })));
            }

            if (this.activeTab === 'sewa') {
                list = list.filter(i => i.kind === 'unit');
            } else if (this.activeTab !== 'all') {
                list = list.filter(i => i.kind === 'product' && i.category === this.activeTab);
            }

            if (this.search.trim()) {
                const q = this.search.trim().toLowerCase();
                list = list.filter(i => i.name.toLowerCase().includes(q));
            }

            return list;
        },

        get cashTender() {
            const n = parseInt((this.cashInput || '').replace(/\D/g, ''), 10);
            return Number.isFinite(n) ? n : 0;
        },

        get kembalian() {
            return this.cashTender - this.total;
        },

        get canCheckout() {
            if (this.cart.length === 0 || this.sending) return false;
            if (this.paymentMethod === 'cash') return this.cashTender >= this.total;
            return true;
        },

        pressKey(k) {
            if (this.cashInput.length >= 11) return;
            this.cashInput = (this.cashInput || '') + k;
        },

        backspace() {
            this.cashInput = (this.cashInput || '').slice(0, -1);
        },

        clearCash() {
            this.cashInput = '';
        },

        setExact() {
            this.cashInput = String(this.total);
        },

        get addableItems() {
            const q = this.modalSearch.trim().toLowerCase();
            if (!q) return [];
            return this.items
                .filter(i => i.name.toLowerCase().includes(q))
                .slice(0, 8);
        },

        get cartCount() {
            return this.cart.reduce((sum, item) => sum + item.qty, 0);
        },

        get subtotal() {
            return this.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
        },

        get discount() {
            if (this.discountMode === 'pct') {
                const pct = Number(this.discountPct);
                if (!Number.isFinite(pct) || pct <= 0) return 0;
                // Persen dibulatkan ke Rupiah; >100% dicap (bukan error —UX).
                return Math.round(this.subtotal * Math.min(100, pct) / 100);
            }
            const n = Number(this.discountInput);
            return Number.isFinite(n) && n > 0 ? n : 0;
        },

        get total() {
            return Math.max(0, this.subtotal - this.discount);
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        formatDate(iso) {
            if (!iso) return '';
            return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
        },

        methodLabel(value) {
            return this.paymentMethods.find(m => m.value === value)?.label ?? value;
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        },

        addToCart(item) {
            if (item.kind === 'unit' && (item.category === 'glamping' || item.category === 'aula')) {
                this.openSchedule(item);
                return;
            }
            if (item.stock <= 0) return;
            const existing = this.cart.find(i => i.key === item.key);
            if (existing) {
                if (existing.qty < item.stock) existing.qty += 1;
            } else {
                this.cart.push({ ...item, qty: 1 });
            }
            this.checkoutError = '';
        },

        openSchedule(item) {
            const today = this.todayJakarta();
            const pkgs = item.category === 'aula' ? this.aulaPackages : this.glampingPackages;
            this.scheduleItem = item;
            this.scheduleForm = {
                package_id: pkgs[0]?.id || '',
                date: today,
                time: this.autoScheduleTime(today),
                name: 'Walk-in (POS)',
            };
            this.scheduleError = '';
            this.scheduleOpen = true;
        },

        closeSchedule() {
            this.scheduleOpen = false;
            this.scheduleItem = null;
            this.scheduleError = '';
        },

        // ===== Shift kas: buka/tutup per shift =====
        async loadShift() {
            try {
                const res = await fetch('/api/pos/shifts/current', { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.shift = data.shift || null;
                this.updateShiftSince();
            } catch (e) {}
        },

        updateShiftSince() {
            if (!this.shift?.opened_at) {
                this.shiftSince = '';
                return;
            }
            const d = new Date(this.shift.opened_at);
            this.shiftSince = 'sejak ' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });
        },

        async openShift() {
            this.shiftSaving = true;
            this.shiftError = '';
            try {
                const res = await fetch('/api/pos/shifts/open', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ opening_cash: this.openingInput ?? 0 }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.shift = data.shift;
                    this.openingInput = null;
                    this.shiftResult = '';
                    this.updateShiftSince();
                } else {
                    this.shiftError = data.message || 'Gagal membuka shift.';
                }
            } catch (e) {
                this.shiftError = 'Gagal membuka shift. Periksa koneksi.';
            } finally {
                this.shiftSaving = false;
            }
        },

        openCloseShift() {
            this.closingInput = null;
            this.closingNotes = '';
            this.shiftError = '';
            this.closeShiftOpen = true;
        },

        async closeShift() {
            this.shiftSaving = true;
            this.shiftError = '';
            try {
                const res = await fetch('/api/pos/shifts/close', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ closing_cash_actual: this.closingInput ?? 0, notes: this.closingNotes || null }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.closeShiftOpen = false;
                    this.shift = null;
                    this.shiftResult = data.message || 'Shift ditutup.';
                    setTimeout(() => { this.shiftResult = ''; }, 15000);
                } else {
                    this.shiftError = data.message || 'Gagal menutup shift.';
                }
            } catch (e) {
                this.shiftError = 'Gagal menutup shift. Periksa koneksi.';
            } finally {
                this.shiftSaving = false;
            }
        },

        // ===== Pesanan ditahan (hold) — keranjang disimpan, pelanggan berikutnya dilayani =====
        async loadQris() {
            try {
                const res = await fetch('/api/pos/qris', { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.qrisUrl = data.url || '';
            } catch (e) {}
        },

        async loadHolds() {
            try {
                const res = await fetch('/api/pos/holds', { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.holds = data.holds || [];
            } catch (e) {}
        },

        timeAgo(iso) {
            if (!iso) return '';
            const diffMin = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
            if (diffMin < 1) return 'baru saja';
            if (diffMin < 60) return diffMin + ' menit lalu';
            const hours = Math.round(diffMin / 60);
            if (hours < 24) return hours + ' jam lalu';
            return Math.round(hours / 24) + ' hari lalu';
        },

        openHoldModal() {
            if (this.cart.length === 0) return;
            this.holdError = '';
            this.holdCustomerName = '';
            this.holdModalOpen = true;
        },

        async holdCart() {
            if (this.cart.length === 0 || this.holding) return;
            this.holding = true;
            this.holdError = '';
            try {
                const time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });
                const customer = (this.holdCustomerName || '').trim();
                const note = (customer ? customer + ' · ' : '') + this.cart.length + ' jenis · ' + time;
                const res = await fetch('/api/pos/holds', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ items: this.cart, note }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.cart = [];
                    this.cashInput = '';
                    this.checkoutOpen = false;
                    this.holdModalOpen = false;
                    await this.loadHolds();
                } else {
                    this.holdError = data.message || 'Gagal menahan pesanan.';
                }
            } catch (e) {
                this.holdError = 'Koneksi gagal. Periksa jaringan Anda.';
            } finally {
                this.holding = false;
            }
        },

        async openHolds() {
            this.holdError = '';
            this.holdsOpen = true;
            await this.loadHolds();
        },

        async resumeHold(hold) {
            this.holdError = '';
            if (this.cart.length > 0 && !confirm('Keranjang saat ini akan DIGANTIKAN dengan pesanan ditahan. Lanjutkan?')) {
                return;
            }

            // Segarkan stok & harga dari data terbaru (hold hanya snapshot draft).
            const restored = [];
            for (const item of hold.items || []) {
                const fresh = item.kind === 'product'
                    ? this.products.find((p) => p.id === item.id)
                    : this.units.find((u) => u.id === item.id);

                if (!fresh) {
                    this.holdError = `"${item.name}" tidak lagi tersedia di loket ini — hapus hold tersebut.`;
                    return;
                }

                restored.push({
                    ...item,
                    stock: fresh.stock,
                    // Harga paket terkunci saat dijadwalkan; harga produk/unit disegarkan.
                    price: item.package_id ? item.price : Number(fresh.price),
                });
            }

            this.cart = restored;
            this.cashInput = '';
            this.holdsOpen = false;

            await this.silentDelete('/api/pos/holds/' + hold.id);
            await this.loadHolds();
        },

        async deleteHold(hold) {
            if (!confirm('Hapus pesanan ditahan "' + (hold.note || hold.item_count + ' jenis') + '"?')) {
                return;
            }
            await this.silentDelete('/api/pos/holds/' + hold.id);
            await this.loadHolds();
        },

        async silentDelete(url) {
            try {
                await fetch(url, { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken() } });
            } catch (e) {}
        },

        // Enter di kolom pencarian = tambah cepat jika exact match barcode.
        quickBarcodeAdd() {
            const q = this.search.trim();
            if (!q) return;
            this.scanError = '';
            this.handleScanText(q);
            if (!this.scanError) {
                this.search = '';
            }
        },

        // ===== Scan barcode/QR produk (kamera + input manual) =====
        async openScanner() {
            this.scanOpen = true;
            this.scanError = '';
            this.scanManual = '';

            // Kamera (getUserMedia) wajib secure context — same guidance as
            // scanner check-in; modal tetap terbuka untuk input manual.
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                this.scanError = 'Browser memblokir kamera pada alamat HTTP (tidak aman). Buka lewat HTTPS (domain produksi/tunnel), atau di Chrome Android aktifkan chrome://flags → "Insecure origins treated as secure" lalu tambahkan ' + window.location.origin + '. Sementara itu gunakan input manual di bawah.';
                return;
            }

            if (typeof Html5Qrcode === 'undefined') {
                this.scanError = 'Pustaka scanner gagal dimuat (cek koneksi internet). Gunakan input manual barcode di bawah.';
                return;
            }

            this.$nextTick(async () => {
                try {
                    if (!this.posScanner) {
                        this.posScanner = new Html5Qrcode('pos-scanner-reader', { verbose: false });
                    }
                    await this.posScanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 220, height: 220 }, aspectRatio: 1.0 },
                        (decodedText) => this.handleScanText(decodedText),
                        () => {}
                    );
                } catch (e) {
                    const msg = (e && (e.name || e.message)) ? String(e.name || e.message) : '';
                    this.scanError = /NotAllowed|Permission/i.test(msg)
                        ? 'Izin kamera ditolak. Izinkan kamera di browser (gembok di address bar), atau gunakan input manual.'
                        : 'Kamera tidak tersedia — gunakan input manual barcode.';
                }
            });
        },

        async closeScanner() {
            this.scanOpen = false;
            try {
                if (this.posScanner) {
                    await this.posScanner.stop();
                    await this.posScanner.clear();
                }
            } catch (e) {}
            this.posScanner = null;
        },

        handleScanText(raw) {
            const code = (raw || '').trim();
            if (!code) return;
            // Debounce: kamera bisa decode frame yang sama berkali-kali.
            const now = Date.now();
            if (code === this.lastScanCode && now - this.scanHandledAt < 1500) return;
            this.lastScanCode = code;
            this.scanHandledAt = now;

            // GuardQR: e-tiket/reservasi BUKAN produk — arahkan ke scanner
            // check-in (payload tiket: hash 64 heks atau order code SIRES-/POS-).
            if (/^[a-fA-F0-9]{64}$/.test(code) || /^(SIRES|POS)-/i.test(code)) {
                this.scanError = 'Ini QR e-tiket/reservasi — scan di scanner CHECK-IN. Di loket kasir yang discan adalah QR produk atau barcode produk.';
                return;
            }

            // Barcode EAN-13 langsung, ATAU URL QR label produk (UMKM/suvenir):
            // https://…/produk/{id} — dicocokkan ke produk di loket ini.
            const qrMatch = code.match(/\/produk\/(\d+)(?:[?#].*)?$/);
            const product = this.products.find(p => (p.barcode || '') === code)
                ?? (qrMatch ? this.products.find(p => String(p.id) === qrMatch[1]) : null);
            if (!product) {
                this.scanError = `Barcode "${code}" tidak dikenali — produk dengan barcode itu tidak ada di loket ini.`;
                return;
            }
            if (product.stock <= 0) {
                this.scanError = `Stok "${product.name}" habis.`;
                return;
            }

            this.addToCart({
                key: 'p-' + product.id, id: product.id, name: product.name, category: product.category,
                price: Number(product.price), stock: product.stock, kind: 'product',
                icon: this.iconFor({ kind: 'product', category: product.category }),
                images: product.images ?? [],
            });
            this.scanError = '';
            this.showScanInfo(product);
            this.closeScanner();
        },

        // Konfirmasi scan sukses: nama + harga + qty di keranjang (kasir
        // memverifikasi produk yang dipindai & harganya — auto-hide 3 dtk).
        showScanInfo(product) {
            const inCart = this.cart.find(i => i.key === 'p-' + product.id);
            this.scanInfo = {
                name: product.name,
                priceText: this.formatIDR(product.price),
                qty: inCart ? inCart.qty : 1,
            };
            clearTimeout(this.scanInfoTimer);
            this.scanInfoTimer = setTimeout(() => { this.scanInfo = null; }, 3000);
        },

        submitScanManual() {
            this.handleScanText(this.scanManual);
            if (!this.scanError) this.scanManual = '';
        },

        selectedGlampingPackage() {
            const pkgs = this.scheduleItem?.category === 'aula' ? this.aulaPackages : this.glampingPackages;
            return pkgs.find(p => p.id === this.scheduleForm.package_id) || null;
        },

        async confirmSchedule() {
            const item = this.scheduleItem;
            if (!item) return;
            const pkg = this.selectedGlampingPackage();
            if (!pkg || !this.scheduleForm.date) {
                this.scheduleError = 'Pilih paket dan tanggal mulai.';
                return;
            }
            const autoTime = this.autoScheduleTime(this.scheduleForm.date);
            this.scheduleForm.time = autoTime;
            this.scheduleChecking = true;
            this.scheduleError = '';
            try {
                const type = this.scheduleItem?.category === 'aula' ? 'aula' : 'glamping';
                const params = new URLSearchParams({
                    check_in: this.scheduleForm.date,
                    check_in_time: autoTime,
                    package_id: pkg.id,
                    quantity: '1',
                });
                const endpoint = type === 'aula' ? '/api/pos/aula-availability' : '/api/pos/glamping-availability';
                const res = await fetch(`${endpoint}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!res.ok || !data.available) {
                    const left = data.available_slots ?? 0;
                    this.scheduleError = data.message || (type === 'glamping'
                        ? `Slot glamping tidak tersedia. Sisa tenda kosong: ${left} dari 6 (tenda aktif/terisi terhitung terpakai).`
                        : `Slot aula tidak tersedia (sisa ${left}). Aula mungkin sedang digunakan.`);
                    return;
                }
                const isToday = this.scheduleForm.date === this.todayJakarta();
                this.cart.push({
                    ...item,
                    key: `${item.key}-${Date.now()}-${Math.random().toString(36).slice(2,6)}`,
                    qty: 1,
                    price: Number(pkg.price),
                    package_id: pkg.id,
                    package_name: pkg.name,
                    package_duration_hours: pkg.duration_hours,
                    check_in_date: this.scheduleForm.date,
                    check_in_time: autoTime,
                    visitor_name: (this.scheduleForm.name || 'Walk-in (POS)').trim() || 'Walk-in (POS)',
                    schedule_label: `${pkg.name} · ${this.scheduleForm.date} · ${isToday ? 'mulai sekarang' : 'mulai 08:00'} (durasi ${pkg.duration_hours} jam)`,
                });
                this.closeSchedule();
                this.checkoutError = '';
            } catch (e) {
                this.scheduleError = 'Gagal mengecek ketersediaan slot.';
            } finally {
                this.scheduleChecking = false;
            }
        },

        incQty(item) {
            if (item.qty < item.stock) item.qty += 1;
        },

        decQty(item) {
            if (item.qty > 1) {
                item.qty -= 1;
            } else {
                this.removeItem(item);
            }
        },

        removeItem(item) {
            this.cart = this.cart.filter(i => i.key !== item.key);
        },

        async checkout() {
            if (!this.canCheckout) return;
            this.sending = true;
            this.checkoutError = '';

            const payload = {
                payment_method: this.paymentMethod,
                items: this.cart.map(item => item.kind === 'product'
                    ? { product_id: item.id, quantity: item.qty }
                    : {
                        unit_id: item.id,
                        quantity: item.qty,
                        package_id: item.package_id || null,
                        check_in_date: item.check_in_date || null,
                        check_in_time: item.check_in_time || null,
                        visitor_name: item.visitor_name || null,
                    }),
                discount: this.discount || 0,
                discount_reason: this.discount > 0 ? (this.discountReason || null) : null,
            };

            try {
                const res = await fetch('/api/pos/checkout', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    const isCash = this.paymentMethod === 'cash';
                    this.receipt = {
                        ...data.transaction,
                        cash_received: isCash ? Number(this.cashTender) : null,
                        change_amount: isCash ? Math.max(0, Number(this.kembalian)) : null,
                    };
                    this.cart = [];
                    this.cashInput = '';
                    this.paymentMethod = 'cash';
                    this.discountInput = null;
                    this.discountMode = 'rp';
                    this.discountPct = null;
                    this.discountReason = '';
                    this.showReceipt = true;
                    await this.init();
                } else {
                    this.checkoutError = data.message || 'Checkout gagal. Coba lagi.';
                }
            } catch (e) {
                this.checkoutError = 'Koneksi gagal. Periksa jaringan Anda.';
            } finally {
                this.sending = false;
            }
        },

        openCheckout() {
            if (this.cart.length === 0) return;
            this.checkoutError = '';
            this.modalSearch = '';
            this.calcOpen = false;
            this.discountInput = null;
            this.discountMode = 'rp';
            this.discountPct = null;
            this.discountReason = '';
            this.checkoutOpen = true;
        },

        closeCheckout() {
            this.checkoutOpen = false;
        },

        closeReceipt() {
            this.showReceipt = false;
            this.receipt = null;
            this.cashInput = '';
        },

        printReceipt() {
            this.$nextTick(() => {
                setTimeout(() => window.print(), 50);
            });
        },

        receiptText() {
            const r = this.receipt;
            if (!r) return '';
            const kasir = {{ Js::from(auth()->user()->name) }};
            const line = '------------------------';
            const lines = [
                'SIRESTEDUH',
                'BUMDes Wisata Teduh',
                '--- STRUK PENJUALAN ---',
                'No. #' + r.id,
                'Tanggal: ' + this.formatDate(r.created_at),
                'Kasir: ' + kasir,
                line,
            ];
            (r.details || []).forEach(d => {
                const qty = Number(d.quantity || 0);
                const sub = Number(d.subtotal || 0);
                lines.push(qty + 'x ' + d.name);
                lines.push('  @ ' + this.formatIDR(sub / Math.max(1, qty)) + ' = ' + this.formatIDR(sub));
            });
            lines.push(line);
            lines.push('TOTAL: ' + this.formatIDR(r.total_amount));
            if (r.cash_received != null) lines.push('TUNAI: ' + this.formatIDR(r.cash_received));
            if (r.change_amount != null) lines.push('KEMBALIAN: ' + this.formatIDR(r.change_amount));
            lines.push('METODE: ' + this.methodLabel(r.payment_method));
            lines.push(line);
            lines.push('Terima kasih atas kunjungan Anda!');
            return lines.join('\n');
        },

        async shareReceipt() {
            const text = this.receiptText();
            if (!text) return;
            try {
                if (navigator.share) {
                    await navigator.share({ title: 'Struk SIRESTEDUH #' + (this.receipt?.id ?? ''), text });
                    return;
                }
            } catch (e) {}
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                    alert('Teks struk disalin. Tempelkan ke aplikasi printer Bluetooth Anda.');
                    return;
                }
            } catch (e) {}
            window.prompt('Salin teks struk ini:', text);
        },
    };
}
</script>
@endsection
