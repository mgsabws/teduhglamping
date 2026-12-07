@extends('layouts.admin')
@section('page-title', 'Unit Sewa')


@section('content')
<div x-data="unitsPage()" x-init="load()" class="space-y-4 sm:space-y-5">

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
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14"><x-icon name="tent" class="w-6 h-6 sm:w-7 sm:h-7" /></span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200">Manajemen Aset Wisata</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Unit Sewa &amp; Paket</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">Kelola glamping, aula, alat wisata, serta harga paket untuk pemesanan online dan POS.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-stretch gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10"><x-icon name="package" class="w-4 h-4" /></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Total Unit</span>
                        <span class="block text-sm font-extrabold tabular-nums" x-text="units.length">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-emerald-400/15 px-3 py-2 ring-1 ring-emerald-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/80">Glamping</span>
                        <span class="block text-sm font-extrabold tabular-nums text-emerald-100" x-text="glampingUnitsCount">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-sky-400/10 px-3 py-2 ring-1 ring-sky-300/25 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-sky-100/80">Aula</span>
                        <span class="block text-sm font-extrabold tabular-nums text-sky-100" x-text="aulaUnitsCount">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-amber-400/15 px-3 py-2 ring-1 ring-amber-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-amber-100/80">Alat Wisata</span>
                        <span class="block text-sm font-extrabold tabular-nums text-amber-100" x-text="alatUnitsCount">0</span>
                    </span>
                </span>
            </div>
        </div>
    </section>

    {{-- Tabs --}}
    <div data-scroll-reveal class="rounded-xl border border-gray-200/80 bg-white p-1.5 shadow-sm" style="--scroll-reveal-delay: 80ms;">
        <div class="grid grid-cols-1 gap-1 sm:grid-cols-3">
            <button type="button" @click="activeTab = 'units'"
                    :class="activeTab === 'units' ? 'bg-emerald-700 text-white shadow-sm' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700'"
                    class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold transition-all duration-200">
                <x-icon name="tent" class="w-4 h-4" />
                <span>Unit Sewa</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                      :class="activeTab === 'units' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                      x-text="units.length">0</span>
            </button>
            <button type="button" @click="activeTab = 'glamping'"
                    :class="activeTab === 'glamping' ? 'bg-amber-600 text-white shadow-sm' : 'text-gray-600 hover:bg-amber-50 hover:text-amber-700'"
                    class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold transition-all duration-200">
                <x-icon name="banknotes" class="w-4 h-4" />
                <span>Paket Glamping</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                      :class="activeTab === 'glamping' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                      x-text="glampingPackages.length">0</span>
            </button>
            <button type="button" @click="activeTab = 'aula'"
                    :class="activeTab === 'aula' ? 'bg-blue-700 text-white shadow-sm' : 'text-gray-600 hover:bg-blue-50 hover:text-blue-700'"
                    class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold transition-all duration-200">
                <x-icon name="building" class="w-4 h-4" />
                <span>Paket Aula</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                      :class="activeTab === 'aula' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                      x-text="aulaPackages.length">0</span>
            </button>
        </div>
    </div>

    {{-- Units tab --}}
    <div x-show="activeTab === 'units'" x-cloak data-scroll-reveal class="card-hover-lift overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 160ms;">
        <div class="flex flex-col gap-3 border-b border-gray-100 px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 ring-1 ring-emerald-100"><x-icon name="tent" class="w-4 h-4 text-emerald-600" /></span>
                <div>
                    <p class="text-sm font-bold text-gray-800">Daftar Unit</p>
                    <p class="text-[10px] text-gray-400">Glamping, aula, dan alat wisata — kelola harga &amp; stok.</p>
                </div>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" x-model="unitQuery" placeholder="Cari unit..."
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 py-2 pl-9 pr-3 text-sm font-medium text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30 sm:w-48">
                </div>
                <select x-model="filterType" class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/30">
                    <option value="">Semua Tipe</option>
                    <option value="glamping">Glamping</option>
                    <option value="aula">Aula</option>
                    <option value="alat_wisata">Alat Wisata</option>
                </select>
                <button type="button" @click="openModal()"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
                    <span class="text-base">＋</span> Tambah Unit
                </button>
            </div>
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
        <div x-show="!loading && filteredUnits.length === 0" x-cloak class="px-4 py-16 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-emerald-50 ring-1 ring-emerald-100"><x-icon name="tent" class="w-8 h-8 text-emerald-600" /></span>
            <p class="mt-3 font-bold text-gray-800" x-text="units.length === 0 ? 'Belum ada unit' : 'Unit tidak ditemukan'"></p>
            <p class="mt-1 text-sm text-gray-400" x-text="units.length === 0 ? 'Tambahkan unit pertama untuk mulai mengelola aset wisata.' : 'Coba ubah kata kunci atau filter tipe unit.'"></p>
        </div>

        {{-- Table --}}
        <div tabindex="0" role="region" aria-label="Tabel unit sewa" x-show="!loading && filteredUnits.length > 0" x-cloak class="overflow-x-auto">
            <table class="rtable w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/80 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3 pl-5">Nama</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3 text-right">Harga</th>
                        <th class="px-4 py-3 text-center">Kapasitas</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="unit in filteredUnits" :key="unit.id">
                        <tr class="align-middle transition-colors hover:bg-emerald-50/40">
                            <td data-label="Nama" class="px-4 py-3 pl-5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <template x-if="unit.images?.length">
                                        <img :src="unit.images?.[0]?.url" :alt="unit.name" class="h-11 w-11 shrink-0 rounded-xl border border-gray-100 object-cover shadow-sm">
                                    </template>
                                    <template x-if="!unit.images?.length">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-teal-50 text-lg ring-1 ring-emerald-100" x-html="typeIcon(unit.type)"></span>
                                    </template>
                                    <div class="min-w-0">
                                        <p class="break-words font-semibold leading-snug text-gray-800" x-text="unit.name"></p>
                                        <p class="text-[10px] font-mono text-gray-400" x-text="'#' + unit.id"></p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Tipe" class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1" :class="typeBadge(unit.type)">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="typeDot(unit.type)"></span>
                                    <span x-text="typeLabel(unit.type)"></span>
                                </span>
                            </td>
                            <td data-label="Harga" class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-emerald-800" x-text="formatIDR(unit.price)"></td>
                            <td data-label="Kapasitas" class="px-4 py-3 text-center text-gray-600" x-text="unit.capacity + ' org'"></td>
                            <td data-label="Stok" class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <input type="number" min="0" :value="unit.stock"
                                           @keydown.enter="$event.target.blur()"
                                           @change="updateStock(unit, $event.target.value)"
                                           class="w-16 rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-sm font-semibold text-gray-800 outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/30">
                                    <span class="text-xs font-bold text-emerald-600" x-show="stockSavedId === unit.id" x-cloak>✓</span>
                                </div>
                            </td>
                            <td data-label="Deskripsi" class="max-w-56 truncate px-4 py-3 text-xs text-gray-500" :title="unit.description" x-text="unit.description ?? '—'"></td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click="openModal(unit)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </button>
                                    <button type="button" @click="destroy(unit)"
                                            :disabled="unitHasHistory(unit)"
                                            :title="unitHasHistory(unit) ? 'Punya riwayat sewa/transaksi — tidak bisa dihapus' : 'Hapus unit'"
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

    {{-- Glamping packages tab --}}
    <div x-show="activeTab === 'glamping'" x-cloak data-scroll-reveal class="card-hover-lift overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 160ms;">
        <div class="flex flex-col gap-3 border-b border-gray-100 bg-gradient-to-r from-amber-50/80 to-white px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 ring-1 ring-amber-200/60"><x-icon name="banknotes" class="w-4 h-4 text-amber-600" /></span>
                <div>
                    <p class="text-sm font-bold text-gray-800">Harga Paket Glamping</p>
                    <p class="text-[10px] text-gray-400">Atur paket &amp; harga sewa glamping per jam/jadwal.</p>
                </div>
            </div>
            <button type="button" @click="openPackageModal()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-amber-700">
                <span class="text-base">＋</span> Tambah Paket
            </button>
        </div>

        <div x-show="loading" x-cloak class="space-y-2 p-4">
            <template x-for="i in 3" :key="i">
                <div class="h-14 animate-pulse rounded-xl border border-gray-100 bg-gray-50/60"></div>
            </template>
        </div>

        <div x-show="!loading && glampingPackages.length === 0" x-cloak class="px-4 py-16 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-amber-50 ring-1 ring-amber-100"><x-icon name="banknotes" class="w-8 h-8 text-amber-600" /></span>
            <p class="mt-3 font-bold text-gray-800">Belum ada paket glamping</p>
            <p class="mt-1 text-sm text-gray-400">Tambahkan paket untuk menentukan harga sewa glamping.</p>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel paket glamping" x-show="!loading && glampingPackages.length > 0" x-cloak class="overflow-x-auto">
            <table class="rtable w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/80 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3 pl-5">Paket</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3 text-center">Durasi</th>
                        <th class="px-4 py-3 text-right">Harga</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="pkg in glampingPackages" :key="pkg.id">
                        <tr class="align-top transition-colors hover:bg-amber-50/30">
                            <td data-label="Paket" class="px-4 py-3.5 pl-5">
                                <p class="font-semibold text-gray-800" x-text="pkg.name"></p>
                                <div class="mt-1 space-y-0.5 text-[11px]">
                                    <p class="text-emerald-700" x-show="(pkg.includes||[]).length" x-text="(pkg.includes||[]).join(' · ')"></p>
                                    <p class="text-gray-500" x-show="(pkg.facilities||[]).length" x-text="(pkg.facilities||[]).join(' · ')"></p>
                                    <p class="text-amber-700" x-show="pkg.requirements" x-text="pkg.requirements"></p>
                                    <p class="text-gray-400" x-show="pkg.notes" x-text="pkg.notes"></p>
                                </div>
                            </td>
                            <td data-label="Kode" class="px-4 py-3.5 font-mono text-xs text-gray-500" x-text="pkg.code"></td>
                            <td data-label="Durasi" class="px-4 py-3.5 text-center text-gray-700" x-text="pkg.duration_hours + ' jam'"></td>
                            <td data-label="Harga" class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums text-emerald-800" x-text="formatIDR(pkg.price)"></td>
                            <td data-label="Status" class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1"
                                      :class="pkg.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-gray-50 text-gray-500 ring-gray-100'">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="pkg.is_active ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                                    <span x-text="pkg.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 pr-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click="openPackageModal(pkg)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </button>
                                    <button type="button" @click="destroyPackage(pkg)"
                                            class="inline-flex items-center justify-center rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-rose-600 transition hover:border-rose-200 hover:bg-rose-100">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="border-t border-amber-100/60 bg-amber-50/40 px-4 py-3 text-[11px] text-gray-500 sm:px-5">
            Harga paket glamping dipakai untuk pemesanan online dan kasir (POS). Stok/kapasitas slot mengikuti unit glamping di tab Unit Sewa.
        </div>
    </div>

    {{-- Aula packages tab --}}
    <div x-show="activeTab === 'aula'" x-cloak data-scroll-reveal class="card-hover-lift overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 160ms;">
        <div class="flex flex-col gap-3 border-b border-gray-100 bg-gradient-to-r from-blue-50/80 to-white px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 ring-1 ring-blue-200/60"><x-icon name="building" class="w-4 h-4 text-blue-600" /></span>
                <div>
                    <p class="text-sm font-bold text-gray-800">Harga Paket Aula</p>
                    <p class="text-[10px] text-gray-400">Atur paket &amp; harga sewa aula per jam/jadwal.</p>
                </div>
            </div>
            <button type="button" @click="openAulaPackageModal()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-blue-700 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-blue-800">
                <span class="text-base">＋</span> Tambah Paket Aula
            </button>
        </div>

        <div x-show="loading" x-cloak class="space-y-2 p-4">
            <template x-for="i in 3" :key="i">
                <div class="h-14 animate-pulse rounded-xl border border-gray-100 bg-gray-50/60"></div>
            </template>
        </div>

        <div x-show="!loading && aulaPackages.length === 0" x-cloak class="px-4 py-16 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-blue-50 ring-1 ring-blue-100"><x-icon name="building" class="w-8 h-8 text-blue-600" /></span>
            <p class="mt-3 font-bold text-gray-800">Belum ada paket aula</p>
            <p class="mt-1 text-sm text-gray-400">Tambahkan paket untuk menentukan harga sewa aula.</p>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel paket aula" x-show="!loading && aulaPackages.length > 0" x-cloak class="overflow-x-auto">
            <table class="rtable w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/80 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3 pl-5">Paket</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3 text-center">Durasi</th>
                        <th class="px-4 py-3 text-right">Harga</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="pkg in aulaPackages" :key="pkg.id">
                        <tr class="align-middle transition-colors hover:bg-blue-50/30">
                            <td data-label="Paket" class="px-4 py-3.5 pl-5 font-semibold text-gray-800" x-text="pkg.name"></td>
                            <td data-label="Kode" class="px-4 py-3.5 font-mono text-xs text-gray-500" x-text="pkg.code"></td>
                            <td data-label="Durasi" class="px-4 py-3.5 text-center text-gray-700" x-text="pkg.duration_hours + ' jam'"></td>
                            <td data-label="Harga" class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums text-emerald-800" x-text="formatIDR(pkg.price)"></td>
                            <td data-label="Status" class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1"
                                      :class="pkg.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-gray-50 text-gray-500 ring-gray-100'">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="pkg.is_active ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                                    <span x-text="pkg.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 pr-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" @click="openAulaPackageModal(pkg)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </button>
                                    <button type="button" @click="destroyAulaPackage(pkg)"
                                            class="inline-flex items-center justify-center rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-rose-600 transition hover:border-rose-200 hover:bg-rose-100">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="border-t border-blue-100/60 bg-blue-50/40 px-4 py-3 text-[11px] text-gray-500 sm:px-5">
            Harga paket aula dipakai untuk pemesanan online dan kasir (POS). Ketersediaan mengikuti kapasitas/slot unit aula per jadwal.
        </div>
    </div>

    {{-- Unit modal --}}
    <div x-show="isModalOpen" x-cloak @keydown.escape.window="closeModal()" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeModal()"></div>
        <form @submit.prevent="save()" class="relative w-full max-w-md overflow-hidden rounded-t-xl bg-white shadow-2xl sm:rounded-xl">
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="tent" class="w-5 h-5" /></span>
                        <h3 class="font-bold" x-text="form.id ? 'Edit Unit' : 'Tambah Unit'"></h3>
                    </div>
                    <button type="button" @click="closeModal()" class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white" aria-label="Tutup modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="max-h-[70vh] space-y-3 overflow-y-auto overscroll-contain p-5">
                <div>
                    <label class="text-xs font-semibold text-gray-500">Nama Unit</label>
                    <input type="text" x-model="form.name" required maxlength="255" placeholder="Tenda Premium Glamping"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Tipe</label>
                        <select x-model="form.type" required class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                            <option value="glamping">Glamping</option>
                            <option value="aula">Aula</option>
                            <option value="alat_wisata">Alat Wisata</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Kapasitas</label>
                        <input type="number" min="1" x-model.number="form.capacity" required class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500" x-text="form.type === 'aula' ? 'Harga Sewa Aula (Rp)' : (form.type === 'glamping' ? 'Harga Referensi Glamping (Rp)' : 'Harga Sewa Alat (Rp)')"></label>
                        <input type="number" min="0" x-model.number="form.price" required class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Stok</label>
                        <input type="number" min="0" x-model.number="form.stock" required class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Deskripsi</label>
                    <textarea x-model="form.description" rows="2" placeholder="Fasilitas, ketentuan sewa..."
                              class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30"></textarea>
                </div>

                {{-- Image gallery --}}
                <div x-show="form.id">
                    <label class="text-xs font-semibold text-gray-500">Foto Unit <span class="font-normal text-gray-400">(tampil di galeri publik)</span></label>
                    <div class="mt-2 grid grid-cols-3 gap-2">
                        <template x-for="(img, i) in form.images" :key="img.id">
                            <div class="group relative aspect-square overflow-hidden rounded-xl border border-gray-200">
                                <img :src="img.url" loading="lazy" :alt="img.alt || 'foto unit'" class="h-full w-full object-cover outline outline-1 -outline-offset-1 outline-black/10">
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
                    Simpan unit dulu untuk menambahkan foto.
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

    {{-- Glamping package modal --}}
    <div x-show="isPackageModalOpen" x-cloak @keydown.escape.window="closePackageModal()" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closePackageModal()"></div>
        <form @submit.prevent="savePackage()" class="relative w-full max-w-md overflow-hidden rounded-t-xl bg-white shadow-2xl sm:rounded-xl">
            <div class="relative overflow-hidden bg-gradient-to-br from-amber-600 via-amber-700 to-amber-900 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="banknotes" class="w-5 h-5" /></span>
                        <h3 class="font-bold" x-text="packageForm.id ? 'Edit Paket Glamping' : 'Tambah Paket Glamping'"></h3>
                    </div>
                    <button type="button" @click="closePackageModal()" class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white" aria-label="Tutup modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="max-h-[70vh] space-y-3 overflow-y-auto overscroll-contain p-5">
                <div x-show="!packageForm.id">
                    <label class="text-xs font-semibold text-gray-500">Kode (unik, tanpa spasi)</label>
                    <input type="text" x-model="packageForm.code" :required="!packageForm.id" maxlength="50" placeholder="glamping_harian_6jam"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Nama Paket</label>
                    <input type="text" x-model="packageForm.name" required maxlength="255" placeholder="Harian / 6 Jam"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Durasi (jam)</label>
                        <input type="number" min="1" max="168" x-model.number="packageForm.duration_hours" required
                               class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Harga (Rp)</label>
                        <input type="number" min="0" x-model.number="packageForm.price" required
                               class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Include <span class="font-normal text-gray-400">(satu item per baris)</span></label>
                    <textarea x-model="packageForm.includes_text" rows="2" placeholder="Welcome Drink&#10;Breakfast 2 orang"
                              class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30"></textarea>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Fasilitas <span class="font-normal text-gray-400">(satu item per baris)</span></label>
                    <textarea x-model="packageForm.facilities_text" rows="4" placeholder="Tenda&#10;Stop charger&#10;Double bed"
                              class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30"></textarea>
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Syarat</label>
                    <input type="text" x-model="packageForm.requirements" maxlength="1000" placeholder="KTP / Surat Nikah / Passport"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Catatan (NB)</label>
                    <textarea x-model="packageForm.notes" rows="2" maxlength="1000" placeholder="Hanya untuk pasangan resmi, untuk keluarga, liburan."
                              class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30"></textarea>
                </div>
                <div class="grid grid-cols-2 items-end gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Urutan</label>
                        <input type="number" min="0" x-model.number="packageForm.sort_order"
                               class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-amber-400 focus:bg-white focus:ring-2 focus:ring-amber-400/30">
                    </div>
                    <label class="inline-flex items-center gap-2 pb-2 text-sm text-gray-700">
                        <input type="checkbox" x-model="packageForm.is_active" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                        Aktif (tampil di pemesanan)
                    </label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-4">
                <button type="button" @click="closePackageModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-100">Batal</button>
                <button type="submit" :disabled="packageSaving"
                        :class="packageSaving ? 'cursor-wait bg-gray-300' : 'bg-amber-600 hover:bg-amber-700'"
                        class="rounded-xl px-5 py-2.5 text-sm font-bold text-white transition"
                        x-text="packageSaving ? 'Menyimpan...' : 'Simpan Paket'"></button>
            </div>
        </form>
    </div>

    {{-- Aula package modal --}}
    <div x-show="isAulaPackageModalOpen" x-cloak @keydown.escape.window="closeAulaPackageModal()" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeAulaPackageModal()"></div>
        <form @submit.prevent="saveAulaPackage()" class="relative w-full max-w-md overflow-hidden rounded-t-xl bg-white shadow-2xl sm:rounded-xl">
            <div class="relative overflow-hidden bg-gradient-to-br from-blue-700 via-blue-800 to-blue-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-sky-300/20 blur-2xl"></div>
                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="building" class="w-5 h-5" /></span>
                        <h3 class="font-bold" x-text="aulaPackageForm.id ? 'Edit Paket Aula' : 'Tambah Paket Aula'"></h3>
                    </div>
                    <button type="button" @click="closeAulaPackageModal()" class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white" aria-label="Tutup modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="max-h-[70vh] space-y-3 overflow-y-auto overscroll-contain p-5">
                <div x-show="!aulaPackageForm.id">
                    <label class="text-xs font-semibold text-gray-500">Kode (unik, tanpa spasi)</label>
                    <input type="text" x-model="aulaPackageForm.code" :required="!aulaPackageForm.id" maxlength="50" placeholder="aula_seharian"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500">Nama Paket</label>
                    <input type="text" x-model="aulaPackageForm.name" required maxlength="255" placeholder="Paket Seharian (8 Jam)"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-400/30">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Durasi (jam)</label>
                        <input type="number" min="1" max="168" x-model.number="aulaPackageForm.duration_hours" required
                               class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-400/30">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Harga (Rp)</label>
                        <input type="number" min="0" x-model.number="aulaPackageForm.price" required
                               class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-400/30">
                    </div>
                </div>
                <div class="grid grid-cols-2 items-end gap-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Urutan</label>
                        <input type="number" min="0" x-model.number="aulaPackageForm.sort_order"
                               class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-400/30">
                    </div>
                    <label class="inline-flex items-center gap-2 pb-2 text-sm text-gray-700">
                        <input type="checkbox" x-model="aulaPackageForm.is_active" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        Aktif (tampil di pemesanan)
                    </label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-4">
                <button type="button" @click="closeAulaPackageModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-100">Batal</button>
                <button type="submit" :disabled="aulaPackageSaving"
                        :class="aulaPackageSaving ? 'cursor-wait bg-gray-300' : 'bg-blue-700 hover:bg-blue-800'"
                        class="rounded-xl px-5 py-2.5 text-sm font-bold text-white transition"
                        x-text="aulaPackageSaving ? 'Menyimpan...' : 'Simpan Paket'"></button>
            </div>
        </form>
    </div>

</div>

<script>
function unitsPage() {
    return {
        units: [],
        glampingPackages: [],
        aulaPackages: [],
        loading: true,
        filterType: '',
        unitQuery: '',
        activeTab: 'units',
        isModalOpen: false,
        isPackageModalOpen: false,
        isAulaPackageModalOpen: false,
        saving: false,
        packageSaving: false,
        aulaPackageSaving: false,
        form: { id: null, name: '', type: 'glamping', price: 0, capacity: 1, stock: 1, description: '' },
        packageForm: { id: null, code: '', name: '', duration_hours: 6, price: 0, includes_text: '', facilities_text: '', requirements: '', notes: '', is_active: true, sort_order: 0 },
        aulaPackageForm: { id: null, code: '', name: '', duration_hours: 4, price: 0, is_active: true, sort_order: 0 },
        stockSavedId: null,
        toast: { message: '', isError: false },
        uploading: false,
        uploadError: '',

        get filteredUnits() {
            let list = this.units;

            if (this.filterType) {
                list = list.filter(u => u.type === this.filterType);
            }

            const q = (this.unitQuery || '').toLowerCase().trim();
            if (q) {
                list = list.filter(u =>
                    (u.name || '').toLowerCase().includes(q)
                    || (u.description || '').toLowerCase().includes(q)
                );
            }

            return list;
        },

        get glampingUnitsCount() {
            return this.units.filter(u => u.type === 'glamping').length;
        },

        get aulaUnitsCount() {
            return this.units.filter(u => u.type === 'aula').length;
        },

        get alatUnitsCount() {
            return this.units.filter(u => u.type === 'alat_wisata').length;
        },

        async load() {
            this.loading = true;
            try {
                const [unitsRes, pkgRes, aulaPkgRes] = await Promise.all([
                    fetch('/api/admin/units', { headers: { 'Accept': 'application/json' } }),
                    fetch('/api/admin/glamping-packages', { headers: { 'Accept': 'application/json' } }),
                    fetch('/api/admin/aula-packages', { headers: { 'Accept': 'application/json' } }),
                ]);
                const data = await unitsRes.json();
                this.units = (data.data || []).map(u => ({ ...u, price: Number(u.price) }));
                try {
                    const pkgData = await pkgRes.json();
                    this.glampingPackages = (pkgData.data || []).map(p => ({ ...p, price: Number(p.price) }));
                } catch (e) { this.glampingPackages = []; }
                try {
                    const aulaData = await aulaPkgRes.json();
                    this.aulaPackages = (aulaData.data || []).map(p => ({ ...p, price: Number(p.price) }));
                } catch (e) { this.aulaPackages = []; }
            } catch (e) {
                this.showToast('Gagal memuat data unit/paket.', true);
            } finally {
                this.loading = false;
            }
        },

        typeLabel(type) {
            return { glamping: 'Glamping', aula: 'Aula', alat_wisata: 'Alat Wisata' }[type] ?? type;
        },

        typeIcon(type) {
            const icons = {
                glamping: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4L3 20h18L12 4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l3-5 3 5"/>',
                aula: '<path stroke-linecap="round" stroke-linejoin="round" d="M6 22V4a1 1 0 011-1h10a1 1 0 011 1v18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 6h4m-4 4h4m-4 4h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M2 22h20"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 22v-4h4v4"/>',
                alat_wisata: '<path stroke-linecap="round" stroke-linejoin="round" d="M8 3l4 8 5-5 5 15H2L8 3z"/>'
            };
            const inner = icons[type] || '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>';
            return `<svg class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${inner}</svg>`;
        },

        typeDot(type) {
            return {
                glamping: 'bg-emerald-500',
                aula: 'bg-blue-500',
                alat_wisata: 'bg-amber-500',
            }[type] ?? 'bg-gray-400';
        },

        typeBadge(type) {
            return {
                glamping: 'bg-emerald-50 text-emerald-700 ring-emerald-100',
                aula: 'bg-blue-50 text-blue-700 ring-blue-100',
                alat_wisata: 'bg-amber-50 text-amber-700 ring-amber-100',
            }[type] ?? 'bg-gray-50 text-gray-600 ring-gray-100';
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        },

        openModal(unit = null) {
            this.form = unit
                ? { ...unit, description: unit.description ?? '', images: unit.images ?? [] }
                : { id: null, name: '', type: 'glamping', price: 0, capacity: 1, stock: 1, description: '', images: [] };
            this.isModalOpen = true;
        },

        closeModal() {
            this.isModalOpen = false;
        },

        async save() {
            this.saving = true;
            const isEdit = !!this.form.id;
            const url = isEdit ? '/api/admin/units/' + this.form.id : '/api/admin/units';
            const method = isEdit ? 'PUT' : 'POST';
            const payload = {
                name: this.form.name,
                type: this.form.type,
                price: this.form.price,
                capacity: this.form.capacity,
                stock: this.form.stock,
                description: this.form.description || null,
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
                    const unit = { ...data.data, price: Number(data.data.price) };
                    this.units = isEdit
                        ? this.units.map(u => (u.id === unit.id ? { ...u, ...unit } : u))
                        : [unit, ...this.units];
                    this.closeModal();
                    this.showToast('Unit tersimpan.');
                } else {
                    this.showToast(this.firstError(data) ?? 'Gagal menyimpan unit.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.saving = false;
            }
        },

        async updateStock(unit, value) {
            const stock = Math.max(0, parseInt(value) || 0);
            try {
                const res = await fetch('/api/admin/units/' + unit.id + '/stock', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify({ stock }),
                });
                if (res.ok) {
                    unit.stock = stock;
                    this.stockSavedId = unit.id;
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
                const res = await fetch('/api/admin/units/' + this.form.id + '/images', {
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
                    this.units = this.units.map(u => u.id === this.form.id ? { ...u, images: this.form.images } : u);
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
                const res = await fetch('/api/admin/units/' + this.form.id + '/images/' + img.id, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.form.images = data.data || [];
                    this.units = this.units.map(u => u.id === this.form.id ? { ...u, images: this.form.images } : u);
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
                const res = await fetch('/api/admin/units/' + this.form.id + '/images/' + img.id + '/replace', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: formData,
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.form.images = data.data || [];
                    this.units = this.units.map(u => u.id === this.form.id ? { ...u, images: this.form.images } : u);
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

        async destroy(unit) {
            if (this.unitHasHistory(unit)) {
                this.showToast('Unit "' + unit.name + '" punya riwayat sewa/transaksi dan tidak dapat dihapus.', true);
                return;
            }
            if (!confirm('Hapus unit "' + unit.name + '"?')) return;
            try {
                const res = await fetch('/api/admin/units/' + unit.id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.units = this.units.filter(u => u.id !== unit.id);
                    this.showToast('Unit dihapus.');
                } else {
                    this.showToast(data.message || 'Gagal menghapus unit.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        unitHasHistory(unit) {
            return (Number(unit.reservations_count) || 0) + (Number(unit.pos_transaction_details_count) || 0) > 0;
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

        openPackageModal(pkg = null) {
            this.packageForm = pkg
                ? {
                    id: pkg.id,
                    code: pkg.code,
                    name: pkg.name,
                    duration_hours: pkg.duration_hours,
                    price: Number(pkg.price),
                    includes_text: (pkg.includes || []).join('\n'),
                    facilities_text: (pkg.facilities || []).join('\n'),
                    requirements: pkg.requirements || '',
                    notes: pkg.notes || '',
                    is_active: !!pkg.is_active,
                    sort_order: pkg.sort_order || 0,
                }
                : { id: null, code: '', name: '', duration_hours: 6, price: 0, includes_text: '', facilities_text: '', requirements: '', notes: '', is_active: true, sort_order: 0 };
            this.isPackageModalOpen = true;
        },

        closePackageModal() {
            this.isPackageModalOpen = false;
        },

        async savePackage() {
            this.packageSaving = true;
            const isEdit = !!this.packageForm.id;
            const url = isEdit ? '/api/admin/glamping-packages/' + this.packageForm.id : '/api/admin/glamping-packages';
            const method = isEdit ? 'PUT' : 'POST';
            const payload = { ...this.packageForm };
            payload.includes = (payload.includes_text || '').split('\n').map(s => s.trim()).filter(Boolean);
            payload.facilities = (payload.facilities_text || '').split('\n').map(s => s.trim()).filter(Boolean);
            delete payload.includes_text;
            delete payload.facilities_text;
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
                    const pkg = { ...data.data, price: Number(data.data.price) };
                    this.glampingPackages = isEdit
                        ? this.glampingPackages.map(p => p.id === pkg.id ? pkg : p)
                        : [...this.glampingPackages, pkg].sort((a,b) => (a.sort_order||0)-(b.sort_order||0));
                    this.closePackageModal();
                    this.showToast('Paket glamping tersimpan.');
                } else {
                    this.showToast(this.firstError(data) ?? 'Gagal menyimpan paket.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.packageSaving = false;
            }
        },

        async destroyPackage(pkg) {
            if (!confirm('Hapus paket "' + pkg.name + '"?')) return;
            try {
                const res = await fetch('/api/admin/glamping-packages/' + pkg.id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.glampingPackages = this.glampingPackages.filter(p => p.id !== pkg.id);
                    this.showToast('Paket glamping dihapus.');
                } else {
                    this.showToast(data.message || 'Gagal menghapus paket.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

        openAulaPackageModal(pkg = null) {
            this.aulaPackageForm = pkg
                ? { id: pkg.id, code: pkg.code, name: pkg.name, duration_hours: pkg.duration_hours, price: Number(pkg.price), is_active: !!pkg.is_active, sort_order: pkg.sort_order || 0 }
                : { id: null, code: '', name: '', duration_hours: 4, price: 0, is_active: true, sort_order: 0 };
            this.isAulaPackageModalOpen = true;
        },

        closeAulaPackageModal() {
            this.isAulaPackageModalOpen = false;
        },

        async saveAulaPackage() {
            this.aulaPackageSaving = true;
            const isEdit = !!this.aulaPackageForm.id;
            const url = isEdit ? '/api/admin/aula-packages/' + this.aulaPackageForm.id : '/api/admin/aula-packages';
            const method = isEdit ? 'PUT' : 'POST';
            try {
                const res = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify({ ...this.aulaPackageForm }),
                });
                const data = await res.json();
                if (res.ok) {
                    const pkg = { ...data.data, price: Number(data.data.price) };
                    this.aulaPackages = isEdit
                        ? this.aulaPackages.map(p => p.id === pkg.id ? pkg : p)
                        : [...this.aulaPackages, pkg].sort((a,b) => (a.sort_order||0)-(b.sort_order||0));
                    this.closeAulaPackageModal();
                    this.showToast('Paket aula tersimpan.');
                } else {
                    this.showToast(this.firstError(data) ?? 'Gagal menyimpan paket aula.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            } finally {
                this.aulaPackageSaving = false;
            }
        },

        async destroyAulaPackage(pkg) {
            if (!confirm('Hapus paket "' + pkg.name + '"?')) return;
            try {
                const res = await fetch('/api/admin/aula-packages/' + pkg.id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.aulaPackages = this.aulaPackages.filter(p => p.id !== pkg.id);
                    this.showToast('Paket aula dihapus.');
                } else {
                    this.showToast(data.message || 'Gagal menghapus paket aula.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal.', true);
            }
        },

    };
}
</script>
@endsection
