@extends('layouts.admin')
@section('page-title', 'Produk')


@section('content')
<div x-data="productsPage()" x-init="load()" class="space-y-4 sm:space-y-5">

    {{-- Toast --}}
    <div x-show="toast.message" x-cloak x-transition
         :class="toast.isError ? 'bg-rose-700' : 'bg-emerald-700'"
         class="fixed bottom-4 right-4 z-50 flex max-w-[calc(100vw-2rem)] items-center gap-3 rounded-xl px-5 py-3.5 text-sm font-semibold text-white shadow-xl sm:bottom-6 sm:right-6">
        <x-icon name="alert-triangle" x-show="toast.isError" x-cloak class="w-5 h-5 shrink-0" /><x-icon name="check-circle" x-show="!toast.isError" x-cloak class="w-5 h-5 shrink-0 text-green-600" /><span x-text="toast.message"></span>
    </div>

    {{-- Hero --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6" style="--scroll-reveal-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="pointer-events-none absolute -right-20 -top-28 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 right-24 h-56 w-56 rounded-full bg-teal-300/10 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

        <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14"><x-icon name="shopping-bag" class="w-6 h-6 sm:w-7 sm:h-7" /></span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200">Katalog &amp; Stok</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Produk</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">F&amp;B, souvenir, merchandise, UMKM, dan tiket masuk dalam satu katalog.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-stretch gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10"><x-icon name="package" class="w-4 h-4" /></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Total Produk</span>
                        <span class="block text-sm font-extrabold tabular-nums" x-text="products.length">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-amber-400/15 px-3 py-2 ring-1 ring-amber-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-amber-100/80">F&amp;B</span>
                        <span class="block text-sm font-extrabold tabular-nums text-amber-100" x-text="fnbCount">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-fuchsia-400/10 px-3 py-2 ring-1 ring-fuchsia-300/25 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-fuchsia-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-fuchsia-100/80">Merchandise</span>
                        <span class="block text-sm font-extrabold tabular-nums text-fuchsia-100" x-text="merchCount">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-lime-400/10 px-3 py-2 ring-1 ring-lime-300/25 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-lime-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-lime-100/80">UMKM</span>
                        <span class="block text-sm font-extrabold tabular-nums text-lime-100" x-text="umkmCount">0</span>
                    </span>
                </span>
            </div>
        </div>
    </section>

    {{-- Toolbar --}}
    <div data-scroll-reveal class="card-hover-lift rounded-xl border border-gray-200/80 bg-white p-4 shadow-sm" style="--scroll-reveal-delay: 80ms;">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative w-full lg:max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-gray-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" x-model="query" placeholder="Cari nama produk..."
                       class="w-full rounded-xl border border-gray-200 bg-gray-50/60 py-2.5 pl-10 pr-10 text-sm font-medium text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                <button type="button" x-show="query.length > 0" x-cloak @click="query = ''"
                        class="absolute inset-y-0 right-2.5 my-auto flex h-6 w-6 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Hapus pencarian">×</button>
            </div>
            <button type="button" @click="openModal()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
                <span class="text-base">＋</span> Tambah Produk
            </button>
        </div>

        <div class="mt-3 flex gap-1.5 overflow-x-auto pb-1">
            <template x-for="tab in tabs" :key="tab.value">
                <button type="button" @click="activeTab = tab.value"
                        :class="activeTab === tab.value ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-emerald-300 hover:text-emerald-700'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition-all duration-200">
                    <span x-html="svgIcon(tab.icon, 'w-3.5 h-3.5')"></span>
                    <span x-text="tab.label"></span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-extrabold"
                          :class="activeTab === tab.value ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                          x-text="countByTab(tab.value)"></span>
                </button>
            </template>
        </div>
    </div>

    {{-- Data card --}}
    <div data-scroll-reveal class="card-hover-lift overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 160ms;">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 sm:px-5">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 ring-1 ring-emerald-100"><svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg></span>
                <div>
                    <p class="text-sm font-bold text-gray-800">Daftar Produk</p>
                    <p class="text-[10px] text-gray-400">Kelola harga, stok, dan akses kasir makanan.</p>
                </div>
            </div>
            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-100">
                <span x-text="filteredProducts.length">0</span> dari <span x-text="products.length">0</span> produk
            </span>
        </div>

        {{-- Loading --}}
        <div x-show="loading" x-cloak class="space-y-2 p-4">
            <template x-for="i in 4" :key="i">
                <div class="flex animate-pulse items-center gap-3 rounded-xl border border-gray-100 p-3">
                    <div class="h-11 w-11 shrink-0 rounded-xl bg-gray-100"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-3 w-1/3 rounded bg-gray-100"></div>
                        <div class="h-3 w-1/2 rounded bg-gray-50"></div>
                    </div>
                    <div class="hidden h-8 w-24 rounded-lg bg-gray-100 sm:block"></div>
                </div>
            </template>
        </div>

        {{-- Empty --}}
        <div x-show="!loading && filteredProducts.length === 0" x-cloak class="px-4 py-16 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-emerald-50 ring-1 ring-emerald-100"><x-icon name="shopping-bag" class="w-8 h-8 text-emerald-600" /></span>
            <p class="mt-3 font-bold text-gray-800" x-text="products.length === 0 ? 'Belum ada produk' : 'Produk tidak ditemukan'"></p>
            <p class="mt-1 text-sm text-gray-400" x-text="products.length === 0 ? 'Tambahkan produk pertama untuk mulai berjualan.' : 'Coba ubah kata kunci atau kategori produk.'"></p>
        </div>

        {{-- Table --}}
        <div tabindex="0" role="region" aria-label="Tabel produk" x-show="!loading && filteredProducts.length > 0" x-cloak class="overflow-x-auto">
            <table class="rtable w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/80 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3 pl-5">Nama</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Harga</th>
                        <th class="px-4 py-3 text-center">Tipe</th>
                        <th class="px-4 py-3 text-center">F&amp;B</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="product in filteredProducts" :key="product.id">
                        <tr class="align-middle transition-colors hover:bg-emerald-50/40">
                            <td data-label="Nama" class="px-4 py-3 pl-5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <template x-if="product.images?.length">
                                        <img :src="product.images?.[0]?.url" :alt="product.name" class="h-11 w-11 shrink-0 rounded-xl border border-gray-100 object-cover shadow-sm">
                                    </template>
                                    <template x-if="!product.images?.length">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-teal-50 text-lg ring-1 ring-emerald-100" x-html="categoryIcon(product.category, 'w-5 h-5 text-emerald-600')"></span>
                                    </template>
                                    <div class="min-w-0">
                                        <p class="break-words font-semibold leading-snug text-gray-800" x-text="product.name"></p>
                                        <p class="text-[10px] font-mono text-gray-400" x-text="'#' + product.id"></p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Kategori" class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1" :class="categoryBadge(product.category)">
                                    <span x-html="categoryIcon(product.category, 'w-4 h-4 text-emerald-600')"></span>
                                    <span x-text="categoryLabel(product.category)"></span>
                                </span>
                            </td>
                            <td data-label="Harga" class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-emerald-800">
                                <span x-text="formatIDR(product.price)"></span>
                                <template x-if="product.weekend_price !== null && product.weekend_price !== undefined && product.weekend_price !== ''">
                                    <span class="mt-0.5 block text-[10px] font-semibold text-amber-600" x-text="'🌞 Weekend: ' + formatIDR(product.weekend_price)"></span>
                                </template>
                            </td>
                            <td data-label="Tipe" class="px-4 py-3 text-center">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1"
                                      :class="product.type === 'addon' ? 'bg-violet-50 text-violet-700 ring-violet-100' : 'bg-sky-50 text-sky-700 ring-sky-100'">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="product.type === 'addon' ? 'bg-violet-500' : 'bg-sky-500'"></span>
                                    <span x-text="product.type === 'addon' ? 'Addon' : 'POS'"></span>
                                </span>
                            </td>
                            <td data-label="F&B" class="px-4 py-3 text-center">
                                <button type="button" @click="toggleForKasirMakanan(product)"
                                        :title="product.for_kasir_makanan ? 'Tampil di kasir makanan — klik untuk sembunyikan' : 'Klik untuk tampilkan di kasir makanan'"
                                        :class="product.for_kasir_makanan ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-gray-200 bg-gray-50 text-gray-400 hover:bg-gray-100'"
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-extrabold transition">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="product.for_kasir_makanan ? 'bg-amber-500' : 'bg-gray-300'"></span>
                                    <span x-text="product.for_kasir_makanan ? 'YA' : 'TIDAK'"></span>
                                </button>
                            </td>
                            <td data-label="Stok" class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <input type="number" min="0" :value="product.stock"
                                           @keydown.enter="$event.target.blur()"
                                           @change="updateStock(product, $event.target.value)"
                                           class="w-16 rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-sm font-semibold text-gray-800 outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/30">
                                    <span class="text-xs font-bold text-emerald-600" x-show="stockSavedId === product.id" x-cloak>✓</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <button type="button" @click="openQrModal(product)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-violet-300 hover:bg-violet-50 hover:text-violet-700"
                                            title="QR produk — cetak label UMKM/suvenir">
                                        🔳 QR
                                    </button>
                                    <button type="button" @click="openStockModal(product)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                        📦 Stok
                                    </button>
                                    <button type="button" @click="openModal(product)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </button>
                                    <button type="button" @click="destroy(product)"
                                            :disabled="productHasHistory(product)"
                                            :title="productHasHistory(product) ? 'Punya riwayat transaksi — tidak bisa dihapus' : 'Hapus produk'"
                                            class="inline-flex items-center justify-center rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-rose-600 transition hover:border-rose-200 hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-40">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add/Edit modal --}}
    <div x-show="isModalOpen" x-cloak @keydown.escape.window="closeModal()" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeModal()"></div>
        <form @submit.prevent="save()" class="relative w-full max-w-md overflow-hidden rounded-t-xl bg-white shadow-2xl sm:rounded-xl">
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="shopping-bag" class="w-5 h-5" /></span>
                        <h3 class="font-bold" x-text="form.id ? 'Edit Produk' : 'Tambah Produk'"></h3>
                    </div>
                    <button type="button" @click="closeModal()" class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white" aria-label="Tutup modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="max-h-[70vh] space-y-3 overflow-y-auto overscroll-contain p-5">
                <div>
                    <label class="text-xs font-semibold text-gray-500">Nama Produk</label>
                    <input type="text" x-model="form.name" required maxlength="255" placeholder="Nasi Goreng / Americano"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Kategori</label>
                        <select x-model="form.category" required @change="onCategoryChange()"
                                class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                            <option value="tiket_masuk">Tiket Masuk</option>
                            <option value="makanan">Makanan</option>
                            <option value="minuman">Minuman</option>
                            <option value="souvenir">Souvenir</option>
                            <option value="baju_merchandise">Baju &amp; Merchandise</option>
                            <option value="produk_umkm">Produk UMKM</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Tipe</label>
                        <select x-model="form.type" class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                            <option value="addon">Addon (Online)</option>
                            <option value="pos">POS (Kasir)</option>
                        </select>
                    </div>
                </div>
                <p x-show="form.category === 'tiket_masuk'" x-cloak class="rounded-xl bg-sky-50 px-3 py-2 text-[11px] text-sky-800 ring-1 ring-sky-100">
                    <x-icon name="ticket" class="w-3.5 h-3.5 inline-block align-[-2px] mr-0.5" /><span class="font-semibold">Addon (Online)</span> = dijual di checkout web &middot; <span class="font-semibold">POS (Kasir)</span> = dijual petugas loket/check-in.
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Harga (Rp)</label>
                        <input type="number" min="0" x-model.number="form.price" required class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Stok</label>
                        <input type="number" min="0" x-model.number="form.stock" required class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Harga Weekend (Rp) <span class="font-normal text-gray-400">— Jumat–Minggu; kosongkan = selalu harga normal</span></label>
                    <input type="number" min="0" x-model="form.weekend_price" placeholder="kosong = tidak ada harga weekend" class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                </div>

                <label class="flex cursor-pointer items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">
                    <input type="checkbox" x-model="form.for_kasir_makanan" class="mt-0.5 accent-amber-600">
                    <span class="text-xs text-amber-900">Tampilkan ke <span class="font-bold">Kasir Makanan (F&amp;B)</span> — kasir makanan hanya menjual produk yang dicentang.</span>
                </label>

                <div>
                    <label class="text-xs font-semibold text-gray-500">Barcode / QR <span class="font-normal text-gray-400">(opsional — scan cepat di kasir)</span></label>
                    <div class="mt-1 flex gap-2">
                        <input type="text" x-model="form.barcode" maxlength="64" placeholder="Contoh: 8991234567890"
                               class="flex-1 min-w-0 rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm font-mono outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                        <button type="button" @click="generateBarcode()"
                                :disabled="!form.id || generatingBarcode"
                                :title="form.id ? 'Buat barcode EAN-13 otomatis' : 'Simpan produk dulu, lalu generate barcode'"
                                class="shrink-0 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed">
                            <span x-text="generatingBarcode ? '…' : '🎲 Buat'"></span>
                        </button>
                    </div>
                    <p class="mt-1 text-[10px] text-gray-400">Harus unik. Kasir bisa scan barcode/QR produk ini di halaman POS untuk menambah keranjang tanpa mencari manual. Tombol 🎲 membuat EAN-13 valid otomatis.</p>
                </div>

                <div>
                    <label class="text-xs font-semibold text-gray-500">Tanggal Kedaluwarsa <span class="font-normal text-gray-400">(opsional — makanan/minuman)</span></label>
                    <input type="date" x-model="form.expired_date"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    <p class="mt-1 text-[10px] text-gray-400">Jika diisi, admin menerima alert Telegram 3 hari sebelum kedaluwarsa (dan saat sudah lewat) — untuk rotasi stok gerai.</p>
                </div>

                {{-- Image gallery --}}
                <div x-show="form.id">
                    <label class="text-xs font-semibold text-gray-500">Foto Produk <span class="font-normal text-gray-400">(tampil di galeri publik)</span></label>
                    <div class="mt-2 grid grid-cols-3 gap-2">
                        <template x-for="(img, i) in form.images" :key="img.id">
                            <div class="group relative aspect-square overflow-hidden rounded-xl border border-gray-200">
                                <img :src="img.url" loading="lazy" :alt="img.alt || 'foto produk'" class="h-full w-full object-cover outline outline-1 -outline-offset-1 outline-black/10">
                                <button type="button" @click="removeImage(img)"
                                        class="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-[11px] leading-none text-white transition hover:bg-rose-600">✕</button>
                                <span class="absolute bottom-1 left-1 rounded bg-black/55 px-1.5 py-0.5 text-[10px] text-white" x-text="'#' + (i + 1)"></span>
                                <label class="absolute bottom-1 right-1 cursor-pointer rounded bg-emerald-700/90 px-2 py-1 text-[10px] font-semibold text-white shadow transition hover:bg-emerald-800" title="Ganti foto">
                                    Ganti
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="replaceImage($event, img)">
                                </label>
                            </div>
                        </template>
                        <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-gray-200 text-[11px] font-semibold text-gray-400 transition hover:border-emerald-400 hover:text-emerald-700">
                            <x-icon name="camera" class="w-6 h-6 text-gray-400" />
                            <span>Tambah Foto</span>
                            <input type="file" accept="image/*" multiple class="hidden" @change="uploadImages($event)">
                        </label>
                    </div>
                    <p x-show="uploading" x-cloak class="mt-2 text-xs text-sky-600">Mengunggah...</p>
                    <p x-show="uploadError" x-cloak class="mt-2 text-xs text-rose-600" x-text="uploadError"></p>
                </div>
                <div x-show="!form.id" x-cloak class="rounded-xl bg-gray-50 px-3 py-2 text-[11px] text-gray-400">
                    Simpan produk dulu untuk menambahkan foto.
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-4">
                <button type="button" @click="closeModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-100">Batal</button>
                <button type="submit" :disabled="saving"
                        :class="saving ? 'cursor-wait bg-gray-300' : 'bg-emerald-700 hover:bg-emerald-800'"
                        class="rounded-xl px-5 py-2.5 text-sm font-bold text-white transition"
                        x-text="saving ? 'Menyimpan...' : 'Simpan'"></button>
            </div>
        </form>
    </div>

    {{-- ===== Modal QR Produk: label cetak UMKM/suvenir ===== --}}
    <div x-show="qrModal" x-cloak @keydown.escape.window="qrModal = null" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-black/50" @click="qrModal = null"></div>
        <div class="relative bg-white w-full sm:w-[92%] sm:max-w-sm rounded-xl shadow-2xl max-h-[92vh] overflow-y-auto overscroll-contain">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-100 bg-white px-5 py-4 sm:rounded-t-xl">
                <div class="min-w-0">
                    <h3 class="truncate font-extrabold text-gray-800 text-sm">🔳 QR Produk</h3>
                    <p class="truncate text-[11px] text-gray-400" x-text="qrModal?.name"></p>
                </div>
                <button type="button" @click="qrModal = null" class="text-gray-400 text-2xl leading-none" aria-label="Tutup">×</button>
            </div>
            <div class="px-5 py-5 text-center">
                <img :src="qrUrl" alt="QR produk" class="mx-auto h-56 w-56 rounded-lg border border-gray-100 bg-white">
                <p class="mt-2 break-all text-[10px] text-gray-400" x-text="qrUrl"></p>
                <p class="mt-1 text-[11px] leading-relaxed text-gray-500">
                    Cetak &amp; tempel pada produk — dipindai kamera HP (halaman info + beli via WA)
                    atau scanner POS (langsung masuk keranjang).
                </p>
                <div class="mt-4 flex justify-center gap-2">
                    <a :href="qrUrl" :download="'qr-produk-' + (qrModal?.id ?? '')"
                       class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-gray-600 transition hover:bg-gray-50">⬇ Unduh</a>
                    <button type="button" @click="printQr()"
                            class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">🖨 Cetak Label</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Modal Stok: restock + riwayat mutasi ===== --}}
    <div x-show="stockModal" x-cloak @keydown.escape.window="stockModal = null" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-black/50" @click="stockModal = null"></div>
        <div class="relative bg-white w-full sm:w-[92%] sm:max-w-md rounded-xl sm:rounded-xl shadow-2xl max-h-[92vh] overflow-y-auto overscroll-contain">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-100 bg-white px-5 py-4 sm:rounded-t-xl">
                <div class="min-w-0">
                    <h3 class="truncate font-extrabold text-gray-800 text-sm">📦 Stok: <span x-text="stockModal?.name"></span></h3>
                    <p class="text-[11px] text-gray-400">Stok saat ini: <b x-text="stockModal?.stock"></b></p>
                </div>
                <button type="button" @click="stockModal = null" class="text-gray-400 text-2xl leading-none" aria-label="Tutup">×</button>
            </div>

            <form class="px-5 py-4 space-y-3" @submit.prevent="saveRestock()">
                <div>
                    <label class="text-xs font-semibold text-gray-500">Jumlah masuk *</label>
                    <input type="number" min="1" max="10000" x-model.number="stockQty" required placeholder="mis. 24"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Catatan <span class="font-normal text-gray-400">(sumber/perjanjian, dsb.)</span></label>
                    <input type="text" x-model="stockNote" maxlength="255" placeholder="mis. pengiriman pasar pagi Jumat"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                </div>
                <p x-show="stockError" x-cloak class="text-xs text-rose-600" x-text="stockError"></p>
                <button type="submit" :disabled="stockSaving || !stockQty"
                        :class="stockSaving ? 'bg-gray-300 cursor-wait' : 'bg-emerald-700 hover:bg-emerald-800'"
                        class="w-full rounded-xl py-2.5 text-sm font-bold text-white transition"
                        x-text="stockSaving ? 'Menyimpan…' : '📦 Catat Stok Masuk'"></button>
            </form>

            <div class="px-5 pb-5">
                <p class="mb-2 text-xs font-bold text-gray-500">Mutasi Terbaru</p>
                <p x-show="stockMovements.length === 0" class="py-2 text-[11px] text-gray-400">Belum ada mutasi tercatat.</p>
                <ul class="divide-y divide-gray-100">
                    <template x-for="m in stockMovements" :key="m.id">
                        <li class="flex items-center justify-between gap-2 py-2">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-gray-700">
                                    <span x-text="m.direction === 'in' ? '📥 Masuk' : (m.direction === 'out' ? '📤 Keluar' : '🔧 Koreksi')"></span>
                                    × <span x-text="m.quantity"></span>
                                </p>
                                <p class="truncate text-[10px] text-gray-400"
                                   x-text="((m.note ? m.note + ' · ' : '') + (m.user_name ?? 'Sistem')) + ' · ' + formatWaktu(m.created_at)"></p>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </div>

</div>

<script>
function productsPage() {
    return {
        products: [],
        loading: true,
        activeTab: 'all',
        query: '',
        isModalOpen: false,
        saving: false,
        generatingBarcode: false,
        stockModal: null,
        qrModal: null,
        stockQty: null,
        stockNote: '',
        stockSaving: false,
        stockError: '',
        stockMovements: [],
        form: { id: null, name: '', barcode: '', category: 'makanan', price: 0, type: 'pos', stock: 0, expired_date: '' },
        stockSavedId: null,
        toast: { message: '', isError: false },
        uploading: false,
        uploadError: '',

        tabs: [
            { value: 'all', label: 'Semua', icon: 'package' },
            { value: 'makanan', label: 'Makanan', icon: 'utensils' },
            { value: 'minuman', label: 'Minuman', icon: 'coffee' },
            { value: 'souvenir', label: 'Souvenir', icon: 'gift' },
            { value: 'baju_merchandise', label: 'Baju', icon: 'shirt' },
            { value: 'produk_umkm', label: 'UMKM', icon: 'store' },
            { value: 'tiket_masuk', label: 'Tiket Masuk', icon: 'ticket' },
        ],

        categoryOptions: [
            { value: 'tiket_masuk', label: 'Tiket Masuk' },
            { value: 'makanan', label: 'Makanan' },
            { value: 'minuman', label: 'Minuman' },
            { value: 'souvenir', label: 'Souvenir' },
            { value: 'baju_merchandise', label: 'Baju & Merchandise' },
            { value: 'produk_umkm', label: 'Produk UMKM' },
        ],

        get filteredProducts() {
            let list = this.activeTab === 'all'
                ? this.products
                : this.products.filter(p => p.category === this.activeTab);

            const q = (this.query || '').toLowerCase().trim();
            if (q) {
                list = list.filter(p =>
                    (p.name || '').toLowerCase().includes(q)
                    || (this.categoryLabel(p.category) || '').toLowerCase().includes(q)
                    || (p.type || '').toLowerCase().includes(q)
                );
            }

            return list;
        },

        get fnbCount() {
            return this.products.filter(p => ['makanan', 'minuman'].includes(p.category)).length;
        },

        get merchCount() {
            return this.products.filter(p => ['souvenir', 'baju_merchandise'].includes(p.category)).length;
        },

        get umkmCount() {
            return this.products.filter(p => p.category === 'produk_umkm').length;
        },

        countByTab(tab) {
            if (tab === 'all') return this.products.length;
            return this.products.filter(p => p.category === tab).length;
        },

        async load() {
            this.loading = true;
            try {
                const res = await fetch('/api/admin/products', { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.products = (data.data || []).map(p => ({ ...p, price: Number(p.price) }));
            } catch (e) {
                this.showToast('Gagal memuat produk.', true);
            } finally {
                this.loading = false;
            }
        },

        categoryIcon(category, cls = 'w-5 h-5') {
            const icons = {
                tiket_masuk: '<path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>', makanan: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 2v20"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>', minuman: '<path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 110 8h-1"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 8h14v9a4 4 0 01-4 4H7a4 4 0 01-4-4V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 2v2m4-2v2m4-2v2"/>',
                souvenir: '<path stroke-linecap="round" stroke-linejoin="round" d="M20 12v10H4V12"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 7h20v5H2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 22V7"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/>', baju_merchandise: '<path stroke-linecap="round" stroke-linejoin="round" d="M20.38 3.46 16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.3l.58 3.47a1 1 0 00.99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 002-2V10h2.15a1 1 0 00.99-.84l.58-3.47a2 2 0 00-1.34-2.3z"/>', produk_umkm: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.8-5.4A1 1 0 015.73 3h12.54a1 1 0 01.93.6L21 9"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 9v11a1 1 0 001 1h14a1 1 0 001-1V9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21v-6h6v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 9h18"/>',
            };
            const inner = icons[category] || '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>';
            return `<svg class="${cls}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${inner}</svg>`;
        },

        svgIcon(name, cls = 'w-5 h-5') {
            const icons = {
                package: '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>', utensils: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 2v20"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>', coffee: '<path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 110 8h-1"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 8h14v9a4 4 0 01-4 4H7a4 4 0 01-4-4V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 2v2m4-2v2m4-2v2"/>', gift: '<path stroke-linecap="round" stroke-linejoin="round" d="M20 12v10H4V12"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 7h20v5H2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 22V7"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/>',
                shirt: '<path stroke-linecap="round" stroke-linejoin="round" d="M20.38 3.46 16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.3l.58 3.47a1 1 0 00.99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 002-2V10h2.15a1 1 0 00.99-.84l.58-3.47a2 2 0 00-1.34-2.3z"/>', store: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.8-5.4A1 1 0 015.73 3h12.54a1 1 0 01.93.6L21 9"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 9v11a1 1 0 001 1h14a1 1 0 001-1V9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21v-6h6v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 9h18"/>', ticket: '<path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>', 'shopping-bag': '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>',
            };
            return `<svg class="${cls}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${icons[name] || icons['shopping-bag']}</svg>`;
        },

        categoryLabel(category) {
            return this.categoryOptions.find(c => c.value === category)?.label ?? category;
        },

        categoryBadge(category) {
            return {
                tiket_masuk: 'bg-sky-50 text-sky-700 ring-sky-100',
                makanan: 'bg-amber-50 text-amber-700 ring-amber-100',
                minuman: 'bg-cyan-50 text-cyan-700 ring-cyan-100',
                souvenir: 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-100',
                baju_merchandise: 'bg-violet-50 text-violet-700 ring-violet-100',
                produk_umkm: 'bg-lime-50 text-lime-700 ring-lime-100',
            }[category] ?? 'bg-gray-50 text-gray-600 ring-gray-100';
        },

        productHasHistory(product) {
            return (Number(product.addons_count) || 0) + (Number(product.pos_details_count) || 0) > 0;
        },

        onCategoryChange() {
            if (!this.form.id && this.form.category === 'tiket_masuk') {
                this.form.type = 'addon';
            }
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        },

        openModal(product = null) {
            this.form = product
                ? { ...product, barcode: product.barcode ?? '', expired_date: product.expired_date ?? '', weekend_price: product.weekend_price ?? '', for_kasir_makanan: !!product.for_kasir_makanan, images: product.images ?? [] }
                : { id: null, name: '', barcode: '', category: 'makanan', price: 0, weekend_price: '', type: 'pos', stock: 0, expired_date: '', for_kasir_makanan: true, images: [] };
            this.isModalOpen = true;
        },

        closeModal() {
            this.isModalOpen = false;
        },

        formatWaktu(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
        },

        // QR produk (label UMKM/suvenir): endpoint PNG stream admin.
        get qrUrl() {
            return this.qrModal ? '/api/admin/products/' + this.qrModal.id + '/qr' : '';
        },

        openQrModal(product) {
            this.qrModal = product;
        },

        printQr() {
            if (!this.qrModal || !this.qrUrl) return;
            const w = window.open('', '_blank');
            if (!w) {
                this.showToast('Izinkan popup untuk mencetak label QR.', true);
                return;
            }
            const name = String(this.qrModal.name).replace(/[<>&]/g, '');
            w.document.write(
                '<html><head><title>QR ' + name + '</title></head>' +
                '<body style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;margin:0;font-family:Inter,Arial,sans-serif;">' +
                '<img src="' + this.qrUrl + '" style="width:300px;height:300px;" alt="QR ' + name + '">' +
                '<h2 style="margin:14px 0 2px;font-size:20px;">' + name + '</h2>' +
                '<p style="margin:0;color:#666;font-size:13px;">Pindai untuk info produk &amp; pembelian · BUMDes Wisata Teduh</p>' +
                '<script>window.onload=function(){window.print();};<\/script>' +
                '</body></html>'
            );
            w.document.close();
        },

        async openStockModal(product) {
            this.stockModal = product;
            this.stockQty = null;
            this.stockNote = '';
            this.stockError = '';
            this.stockMovements = [];
            await this.loadStockMovements(product.id);
        },

        async loadStockMovements(productId) {
            try {
                const res = await fetch(`/api/admin/products/${productId}/movements`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.stockMovements = data.movements || [];
                }
            } catch (e) {}
        },

        async saveRestock() {
            if (!this.stockModal || this.stockSaving) return;
            this.stockSaving = true;
            this.stockError = '';
            try {
                const res = await fetch('/api/admin/products/' + this.stockModal.id + '/restock', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify({ quantity: this.stockQty, note: (this.stockNote || '').trim() || null }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    const newStock = data.stock;
                    this.stockModal = { ...this.stockModal, stock: newStock };
                    this.products = this.products.map((p) => (p.id === this.stockModal.id ? { ...p, stock: newStock } : p));
                    this.showToast(data.message || 'Stok masuk tercatat.');
                    this.stockQty = null;
                    this.stockNote = '';
                    await this.loadStockMovements(this.stockModal.id);
                } else {
                    this.stockError = data.message || this.firstError(data) || 'Gagal mencatat restock.';
                }
            } catch (e) {
                this.stockError = 'Koneksi bermasalah — coba lagi.';
            } finally {
                this.stockSaving = false;
            }
        },

        async generateBarcode() {
            if (!this.form.id || this.generatingBarcode) return;
            this.generatingBarcode = true;
            try {
                const res = await fetch('/api/admin/products/' + this.form.id + '/barcode', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.barcode) {
                    this.form.barcode = data.barcode;
                    this.products = this.products.map(p => (p.id === this.form.id ? { ...p, barcode: data.barcode } : p));
                    this.showToast('Barcode dibuat: ' + data.barcode);
                } else {
                    this.showToast(data.message ?? 'Gagal membuat barcode.', true);
                }
            } catch (e) {
                this.showToast('Gagal membuat barcode. Periksa koneksi.', true);
            } finally {
                this.generatingBarcode = false;
            }
        },

        async save() {
            this.saving = true;
            const isEdit = !!this.form.id;
            const url = isEdit ? '/api/admin/products/' + this.form.id : '/api/admin/products';
            const method = isEdit ? 'PUT' : 'POST';
            const payload = {
                name: this.form.name,
                barcode: (this.form.barcode || '').trim() || null,
                category: this.form.category,
                price: this.form.price,
                weekend_price: this.form.weekend_price === '' || this.form.weekend_price === null || this.form.weekend_price === undefined ? null : Number(this.form.weekend_price),
                type: this.form.type,
                stock: this.form.stock,
                for_kasir_makanan: !!this.form.for_kasir_makanan,
                expired_date: this.form.expired_date || null,
            };

            try {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (res.ok) {
                    const product = { ...data.data, price: Number(data.data.price) };
                    this.products = isEdit
                        ? this.products.map(p => (p.id === product.id ? { ...p, ...product } : p))
                        : [product, ...this.products];
                    this.closeModal();
                    this.showToast('Produk tersimpan.');
                } else {
                    this.showToast(this.firstError(data) ?? 'Gagal menyimpan produk.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.saving = false;
            }
        },

        async updateStock(product, value) {
            const stock = Math.max(0, parseInt(value) || 0);
            try {
                const res = await fetch('/api/admin/products/' + product.id + '/stock', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify({ stock }),
                });
                if (res.ok) {
                    product.stock = stock;
                    this.stockSavedId = product.id;
                    setTimeout(() => { this.stockSavedId = null; }, 1500);
                } else {
                    this.showToast('Gagal update stok.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        async uploadImages(event) {
            const files = event.target.files;

            if (!files || files.length === 0 || !this.form.id) {
                return;
            }

            this.uploading = true;
            this.uploadError = '';

            const formData = new FormData();
            Array.from(files).forEach(f => formData.append('images[]', f));

            try {
                const res = await fetch('/api/admin/products/' + this.form.id + '/images', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: formData,
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    this.form.images = data.data || this.form.images;
                    this.products = this.products.map(p => p.id === this.form.id ? { ...p, images: this.form.images } : p);
                    this.showToast('Foto terunggah.');
                } else {
                    this.uploadError = data.message ?? 'Gagal mengunggah foto.';
                }
            } catch (e) {
                this.uploadError = 'Koneksi gagal.';
            } finally {
                this.uploading = false;
                event.target.value = '';
            }
        },

        async removeImage(img) {
            if (!confirm('Hapus foto ini?')) return;
            try {
                const res = await fetch('/api/admin/products/' + this.form.id + '/images/' + img.id, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.form.images = data.data || [];
                    this.products = this.products.map(p => p.id === this.form.id ? { ...p, images: this.form.images } : p);
                    this.showToast('Foto dihapus.');
                } else {
                    this.showToast(data.message ?? 'Gagal menghapus foto.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        async replaceImage(event, img) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file || !this.form.id) return;

            this.uploading = true;
            this.uploadError = '';
            const formData = new FormData();
            formData.append('image', file);

            try {
                const res = await fetch('/api/admin/products/' + this.form.id + '/images/' + img.id + '/replace', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: formData,
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.form.images = data.data || [];
                    this.products = this.products.map(p => p.id === this.form.id ? { ...p, images: this.form.images } : p);
                    this.showToast('Foto berhasil diganti.');
                } else {
                    this.uploadError = data.message ?? 'Gagal mengganti foto.';
                }
            } catch (e) {
                this.uploadError = 'Koneksi gagal.';
            } finally {
                this.uploading = false;
            }
        },

        async toggleForKasirMakanan(product) {
            const res = await fetch('/api/admin/products/' + product.id, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                body: JSON.stringify({ for_kasir_makanan: !product.for_kasir_makanan }),
            });
            const data = await res.json();

            if (res.ok) {
                const updated = { ...data.data, price: Number(data.data.price) };
                this.products = this.products.map(p => (p.id === updated.id ? { ...p, ...updated } : p));
            } else {
                this.showToast(data.message ?? 'Gagal mengubah akses kasir makanan.', true);
            }
        },

        async destroy(product) {
            if (this.productHasHistory(product)) {
                this.showToast('Produk "' + product.name + '" punya riwayat transaksi dan tidak dapat dihapus.', true);
                return;
            }
            if (!confirm('Hapus produk "' + product.name + '"?')) return;
            try {
                const res = await fetch('/api/admin/products/' + product.id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.products = this.products.filter(p => p.id !== product.id);
                    this.showToast('Produk dihapus.');
                } else {
                    this.showToast(data.message || 'Gagal menghapus produk.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        firstError(data) {
            if (data?.errors) {
                const first = Object.values(data.errors)[0];
                return Array.isArray(first) ? first[0] : String(first);
            }
            return data?.message ?? null;
        },

        showToast(message, isError = false) {
            this.toast = { message, isError };
            setTimeout(() => { this.toast = { message: '', isError: false }; }, 4000);
        },
    };
}
</script>
@endsection
