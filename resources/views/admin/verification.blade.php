@extends('layouts.admin')
@section('page-title', 'Verifikasi Pembayaran')


@section('content')
<div x-data="verificationPage()" x-init="load(); setInterval(() => silentRefresh(), 10000)" class="space-y-4 sm:space-y-5">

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
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14"><x-icon name="credit-card" class="w-6 h-6 sm:w-7 sm:h-7" /></span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-[10px] font-bold text-lime-200">Pembayaran Masuk</p>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2 py-0.5 text-[9px] font-bold text-emerald-50/90 ring-1 ring-white/15 backdrop-blur">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-lime-300 opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-lime-300"></span>
                            </span>
                            Live
                        </span>
                    </div>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Verifikasi Pembayaran</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">Periksa bukti transfer lalu verifikasi atau tolak pembayaran tamu.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-stretch gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-amber-400/15 px-3 py-2 ring-1 ring-amber-300/30 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10 text-sm">⏳</span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-amber-100/80">Menunggu</span>
                        <span class="block text-sm font-extrabold tabular-nums text-amber-100" x-text="totalPending">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10"><x-icon name="banknotes" class="w-4 h-4" /></span>
                    <span class="min-w-0 leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Nilai Tertunda</span>
                        <span class="block truncate text-sm font-extrabold tabular-nums" x-text="formatIDR(pendingAmount)" title="Total nilai pembayaran menunggu">Rp 0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-sky-400/10 px-3 py-2 ring-1 ring-sky-300/25 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10"><x-icon name="paperclip" class="w-4 h-4" /></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-sky-100/80">Bukti Transfer</span>
                        <span class="block text-sm font-extrabold tabular-nums text-sky-100" x-text="withProof">0</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-violet-400/10 px-3 py-2 ring-1 ring-violet-300/25 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10"><x-icon name="activity" class="w-4 h-4" /></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-violet-100/80">Gateway</span>
                        <span class="block text-sm font-extrabold tabular-nums text-violet-100" x-text="gatewayCount">0</span>
                    </span>
                </span>
                <button type="button" @click="load()" :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-lime-400 px-3.5 py-2 text-xs font-extrabold text-emerald-950 shadow-lg shadow-lime-500/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-lime-300 disabled:cursor-wait disabled:opacity-70">
                    <svg class="h-4 w-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Muat ulang
                </button>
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
                <input type="text" x-model="query"
                       placeholder="Cari kode order / nama / WhatsApp..."
                       class="w-full rounded-xl border border-gray-200 bg-gray-50/60 py-2.5 pl-10 pr-10 text-sm font-medium text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                <button type="button" x-show="query.length > 0" x-cloak @click="query = ''"
                        class="absolute inset-y-0 right-2.5 my-auto flex h-6 w-6 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Hapus pencarian">×</button>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 font-bold text-emerald-700 ring-1 ring-emerald-100">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                    Diperbarui otomatis · 10 detik
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 font-bold text-amber-700 ring-1 ring-amber-100">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    <span x-text="totalPending + ' menunggu verifikasi'">0 menunggu verifikasi</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Data card --}}
    <div data-scroll-reveal class="card-hover-lift overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 160ms;">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 sm:px-5">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 ring-1 ring-amber-100"><svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg></span>
                <div>
                    <p class="text-sm font-bold text-gray-800">Antrean Verifikasi</p>
                    <p class="text-[10px] text-gray-400">Klik "Lihat Bukti" untuk memeriksa bukti transfer</p>
                </div>
            </div>
            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-amber-100">
                <span x-text="filteredReservations.length">0</span> dari <span x-text="reservations.length">0</span> pembayaran
            </span>
        </div>

        {{-- Loading skeleton --}}
        <div x-show="loading" x-cloak class="space-y-3 p-4 sm:p-5">
            <template x-for="i in 3" :key="i">
                <div class="animate-pulse rounded-xl border border-gray-100 p-4">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 shrink-0 rounded-full bg-gray-100"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-3 w-1/3 rounded bg-gray-100"></div>
                            <div class="h-3 w-1/2 rounded bg-gray-50"></div>
                        </div>
                        <div class="hidden h-8 w-24 rounded-lg bg-gray-100 sm:block"></div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Error --}}
        <div x-show="error && !loading" x-cloak class="px-4 py-12 text-center">
            <span class="flex mx-auto h-14 w-14 items-center justify-center rounded-xl bg-rose-50 ring-1 ring-rose-100"><x-icon name="alert-triangle" class="w-6 h-6 text-rose-500" /></span>
            <p class="mt-3 text-sm font-bold text-rose-700" x-text="error"></p>
            <button type="button" @click="load()" class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-rose-700">↻ Coba lagi</button>
        </div>

        {{-- Empty --}}
        <div x-show="!loading && !error && reservations.length === 0" x-cloak class="px-4 py-16 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-emerald-50 ring-1 ring-emerald-100"><x-icon name="check-circle" class="w-8 h-8 text-emerald-600" /></span>
            <p class="mt-3 font-bold text-gray-800">Tidak ada pembayaran menunggu verifikasi</p>
            <p class="mt-1 text-sm text-gray-400">Semua bukti transfer sudah diverifikasi. Kerja bagus!</p>
        </div>

        {{-- No search results --}}
        <div x-show="!loading && !error && noResults" x-cloak class="px-4 py-12 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl bg-gray-50 ring-1 ring-gray-100"><x-icon name="search" class="w-6 h-6 text-gray-400" /></span>
            <p class="mt-3 text-sm font-bold text-gray-700">Tidak ada hasil untuk &ldquo;<span x-text="query"></span>&rdquo;</p>
            <p class="mt-1 text-xs text-gray-400">Coba kata kunci lain, mis. kode order atau nama tamu.</p>
        </div>

        {{-- Desktop table --}}
        <div tabindex="0" role="region" aria-label="Tabel antrean verifikasi" x-show="!loading && !error && filteredReservations.length > 0" x-cloak class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[1000px] text-sm">
                <thead class="sticky top-0 z-[1] bg-gray-50/90 backdrop-blur">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3 pl-5">Kode Order</th>
                        <th class="px-4 py-3">Tamu</th>
                        <th class="px-4 py-3">Unit</th>
                        <th class="px-4 py-3">Metode / Ref</th>
                        <th class="px-4 py-3">Jadwal</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Bukti / Status</th>
                        <th class="px-4 py-3 pr-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="r in filteredReservations" :key="r.id">
                        <tr class="align-top transition-colors hover:bg-emerald-50/40">
                            <td class="px-4 py-3.5 pl-5">
                                <p class="font-mono text-xs font-bold text-gray-800" x-text="r.order_code"></p>
                                <p class="mt-0.5 text-[10px] text-gray-400" x-text="r.created_at_human"></p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-100 to-orange-50 text-[11px] font-extrabold text-amber-700 ring-1 ring-amber-100" x-text="(r.visitor_name || '?').charAt(0).toUpperCase()"></span>
                                    <div class="min-w-0">
                                        <p class="max-w-[160px] truncate font-semibold text-gray-800" x-text="r.visitor_name || '-'"></p>
                                        <p class="text-[11px] text-gray-500" x-text="formatWa(r.visitor_whatsapp)"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="max-w-[200px] px-4 py-3.5 text-gray-600">
                                <p class="truncate" x-text="r.unit_name ?? 'Tiket Masuk'"></p>
                                <p class="mt-0.5 text-[10px] text-violet-700" x-show="r.addons && r.addons.length"
                                   x-text="'📦 ' + r.addons.map(a => a.name + ' ×' + a.quantity).join(', ')"></p>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="flex items-center gap-1.5 font-semibold text-gray-700">
                                    <x-icon name="activity" x-show="r.payment_method === 'gateway'" x-cloak class="w-3.5 h-3.5" /><x-icon name="bank" x-show="r.payment_method !== 'gateway'" x-cloak class="w-3.5 h-3.5" />
                                    <span x-text="methodLabel(r)"></span>
                                </div>
                                <div class="mt-0.5 text-[10px] text-gray-500" x-show="r.payment_type" x-text="'Tipe: ' + r.payment_type"></div>
                                <div class="mt-0.5 break-all font-mono text-[9px] text-gray-400" x-show="r.provider_order_id" x-text="'Ref: ' + r.provider_order_id"></div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <p class="text-gray-700" x-text="formatSchedule(r.check_in_date, r.check_in_time)"></p>
                                <p class="mt-0.5 flex items-center gap-1 text-[10px] text-gray-400">
                                    <span>→</span><span x-text="formatSchedule(r.check_out_date, r.check_out_time)"></span>
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums text-emerald-800" x-text="formatIDR(r.total_price)"></td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold"
                                          :class="paymentMeta(r.payment_status).class">
                                        <span class="h-1.5 w-1.5 rounded-full" :class="paymentMeta(r.payment_status).dot"></span>
                                        <span x-text="paymentMeta(r.payment_status).label"></span>
                                    </span>
                                    <button type="button" @click="openProof(r)" :disabled="!r.proof_image"
                                            :class="r.proof_image ? 'border-sky-200 bg-sky-50 text-sky-700 hover:border-sky-300 hover:bg-sky-100' : 'cursor-not-allowed border-gray-200 bg-gray-50 text-gray-300'"
                                            class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-[11px] font-bold transition">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span x-text="r.proof_image ? 'Lihat Bukti' : (r.payment_method === 'gateway' ? 'Otomatis' : 'Tanpa bukti')"></span>
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 pr-5">
                                <div class="flex flex-wrap items-center justify-center gap-1.5">
                                    <button type="button" @click="verify(r)" :disabled="verifyingId === r.id"
                                            :class="verifyingId === r.id ? 'cursor-wait bg-gray-200 text-gray-400' : 'bg-emerald-700 text-white hover:bg-emerald-800'"
                                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition">
                                        <svg x-show="verifyingId === r.id" x-cloak class="animate-spin w-3.5 h-3.5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                                        <svg x-show="verifyingId !== r.id" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span x-text="verifyingId === r.id ? 'Proses...' : 'Verifikasi'"></span>
                                    </button>
                                    <button type="button" @click="reject(r)" :disabled="verifyingId === r.id"
                                            class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-rose-700 disabled:cursor-wait disabled:opacity-60">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <div x-show="!loading && !error && filteredReservations.length > 0" x-cloak class="space-y-3 p-3 md:hidden">
            <template x-for="r in filteredReservations" :key="r.id">
                <div class="relative overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <span class="absolute inset-y-0 left-0 w-1 bg-amber-400"></span>
                    <div class="space-y-3 p-4 pl-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold text-gray-400">Kode Order</p>
                                <p class="break-all font-mono text-sm font-bold text-gray-900" x-text="r.order_code"></p>
                                <p class="text-[10px] text-gray-400" x-text="r.created_at_human"></p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold"
                                  :class="paymentMeta(r.payment_status).class">
                                <span class="h-1.5 w-1.5 rounded-full" :class="paymentMeta(r.payment_status).dot"></span>
                                <span x-text="paymentMeta(r.payment_status).label"></span>
                            </span>
                        </div>

                        <div class="flex items-center gap-2.5 rounded-xl bg-gray-50/70 p-2.5 ring-1 ring-gray-100">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-100 to-orange-50 text-xs font-extrabold text-amber-700 ring-1 ring-amber-100" x-text="(r.visitor_name || '?').charAt(0).toUpperCase()"></span>
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-gray-800" x-text="r.visitor_name || '-'"></p>
                                <p class="break-all text-[11px] text-gray-500" x-text="'WA: ' + formatWa(r.visitor_whatsapp)"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div class="col-span-2 min-w-0">
                                <p class="text-[10px] font-bold text-gray-400">Unit / Tiket</p>
                                <p class="break-words font-medium text-gray-800" x-text="r.unit_name ?? 'Tiket Masuk'"></p>
                                <p class="mt-0.5 break-words text-[10px] text-violet-700" x-show="r.addons && r.addons.length"
                                   x-text="'📦 ' + r.addons.map(a => a.name + ' ×' + a.quantity).join(', ')"></p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold text-gray-400">Check-in</p>
                                <p class="text-gray-700" x-text="formatSchedule(r.check_in_date, r.check_in_time)"></p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold text-gray-400">Check-out</p>
                                <p class="text-gray-700" x-text="formatSchedule(r.check_out_date, r.check_out_time)"></p>
                            </div>
                            <div class="col-span-2 min-w-0">
                                <p class="text-[10px] font-bold text-gray-400">Metode</p>
                                <p class="font-medium text-gray-800" x-text="methodLabel(r)"></p>
                                <p class="break-all font-mono text-[10px] text-gray-400" x-show="r.provider_order_id" x-text="'Ref: ' + r.provider_order_id"></p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-3">
                            <div>
                                <p class="text-[10px] font-bold text-gray-400">Total</p>
                                <p class="text-base font-extrabold tabular-nums text-gray-900" x-text="formatIDR(r.total_price)"></p>
                            </div>
                            <button type="button" @click="openProof(r)" :disabled="!r.proof_image"
                                    :class="r.proof_image ? 'border-sky-200 bg-sky-50 text-sky-700' : 'cursor-not-allowed border-gray-200 bg-gray-50 text-gray-300'"
                                    class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                                <span x-text="r.proof_image ? 'Lihat Bukti' : 'Tanpa bukti'"></span>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="verify(r)" :disabled="verifyingId === r.id"
                                    :class="verifyingId === r.id ? 'cursor-wait bg-gray-200 text-gray-400' : 'bg-emerald-700 text-white'"
                                    class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl text-xs font-bold transition">
                                <svg x-show="verifyingId === r.id" x-cloak class="animate-spin w-3.5 h-3.5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                                <span x-text="verifyingId === r.id ? 'Memproses...' : 'Verifikasi'"></span>
                            </button>
                            <button type="button" @click="reject(r)" :disabled="verifyingId === r.id"
                                    class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-rose-600 text-xs font-bold text-white transition hover:bg-rose-700 disabled:cursor-wait disabled:opacity-60">
                                Tolak
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Proof modal --}}
    <div x-show="proofModalOpen" x-cloak @keydown.escape.window="proofModalOpen = false" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="proofModalOpen = false"></div>
        <div x-show="proofModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
             class="relative w-full max-w-xl overflow-hidden rounded-t-xl border border-gray-100 bg-white shadow-2xl sm:rounded-xl">
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-emerald-100/80">Bukti Transfer</p>
                        <p class="mt-0.5 break-all font-mono text-lg font-extrabold" x-text="proofReservation?.order_code || '-'"></p>
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold"
                              :class="paymentMeta(proofReservation?.payment_status).class">
                            <span class="h-1.5 w-1.5 rounded-full" :class="paymentMeta(proofReservation?.payment_status).dot"></span>
                            <span x-text="paymentMeta(proofReservation?.payment_status).label"></span>
                        </span>
                    </div>
                    <button type="button" @click="proofModalOpen = false" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="max-h-[60vh] space-y-3 overflow-y-auto overscroll-contain bg-gray-50/60 p-4 sm:p-5">
                <template x-if="proofReservation && proofReservation.proof_image">
                    <img :src="'/admin/proofs/' + proofReservation.id" alt="Bukti transfer"
                         class="mx-auto max-h-[42vh] w-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                </template>
                <template x-if="proofReservation && !proofReservation.proof_image">
                    <div class="rounded-xl border border-gray-100 bg-white p-6 text-center">
                        <div class="flex justify-center"><x-icon name="activity" class="w-10 h-10 text-emerald-600" /></div>
                        <p class="mt-2 font-semibold text-gray-700">Pembayaran gateway/otomatis</p>
                        <p class="mt-1 text-xs text-gray-500">Tidak ada bukti upload untuk pembayaran ini.</p>
                        <p class="mt-1 text-xs text-gray-400" x-text="'Metode: ' + methodLabel(proofReservation) + (proofReservation.payment_type ? ' · ' + proofReservation.payment_type : '')"></p>
                        <p class="mt-1 break-all font-mono text-[10px] text-gray-400" x-show="proofReservation.provider_order_id" x-text="'Ref: ' + proofReservation.provider_order_id"></p>
                    </div>
                </template>

                <div class="grid grid-cols-2 gap-2.5 text-sm">
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold text-gray-400">Tamu</p>
                        <p class="break-words font-semibold text-gray-800" x-text="proofReservation?.visitor_name || '-'"></p>
                        <p class="break-all text-[11px] text-gray-500" x-text="formatWa(proofReservation?.visitor_whatsapp)"></p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold text-gray-400">Unit</p>
                        <p class="break-words font-semibold text-gray-800" x-text="proofReservation?.unit_name ?? 'Tiket Masuk'"></p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold text-gray-400">Check-in</p>
                        <p class="font-semibold text-gray-800" x-text="formatSchedule(proofReservation?.check_in_date, proofReservation?.check_in_time)"></p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold text-gray-400">Check-out</p>
                        <p class="font-semibold text-gray-800" x-text="formatSchedule(proofReservation?.check_out_date, proofReservation?.check_out_time)"></p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-100 bg-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <p class="text-[10px] font-bold text-gray-400">Total Pembayaran</p>
                    <p class="text-lg font-extrabold tabular-nums text-emerald-800" x-text="formatIDR(proofReservation?.total_price)"></p>
                </div>
                <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                    <button type="button" @click="reject(proofReservation)" :disabled="verifyingId === proofReservation?.id"
                            class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-rose-700 disabled:cursor-wait disabled:opacity-60">
                        Tolak
                    </button>
                    <button type="button" @click="verify(proofReservation)" :disabled="verifyingId === proofReservation?.id"
                            class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60">
                        <svg x-show="verifyingId === proofReservation?.id" x-cloak class="animate-spin w-3.5 h-3.5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                        <span x-text="verifyingId === proofReservation?.id ? 'Memproses...' : 'Verifikasi'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function verificationPage() {
    return {
        reservations: [],
        totalPending: 0,
        loading: true,
        error: '',
        query: '',
        proofModalOpen: false,
        proofReservation: null,
        verifyingId: null,
        toast: { message: '', isError: false },

        get pendingAmount() {
            return this.reservations.reduce((sum, r) => sum + (Number(r.total_price) || 0), 0);
        },

        get withProof() {
            return this.reservations.filter((r) => !!r.proof_image).length;
        },

        get gatewayCount() {
            return this.reservations.filter((r) => r.payment_method === 'gateway').length;
        },

        get filteredReservations() {
            const q = (this.query || '').toLowerCase().trim();
            if (!q) return this.reservations;

            return this.reservations.filter((r) => {
                const haystack = [
                    r.order_code,
                    r.visitor_name,
                    r.visitor_whatsapp,
                    r.unit_name,
                    r.payment_method,
                    r.payment_provider,
                    r.payment_status,
                    r.provider_order_id,
                ].filter(Boolean).join(' ').toLowerCase();

                return haystack.includes(q);
            });
        },

        get noResults() {
            return (this.query || '').trim() !== ''
                && this.reservations.length > 0
                && this.filteredReservations.length === 0;
        },

        formatWa(raw) {
            // Nomor tersimpan 628… → tampilkan 08… agar familiar
            const digits = String(raw ?? '').replace(/\D/g, '');
            if (digits.startsWith('62')) return '0' + digits.slice(2);
            return String(raw ?? '');
        },

        formatSchedule(date, time) {
            if (!date) return '-';
            return time ? date + ' · ' + time : date;
        },

        methodLabel(r) {
            if (!r) return '-';
            return r.payment_method === 'gateway'
                ? 'Instan (' + (r.payment_provider || 'gateway') + ')'
                : 'Transfer Manual';
        },

        paymentMeta(status) {
            switch (status) {
                case 'verified':
                    return { label: 'Terverifikasi', class: 'border-emerald-200 bg-emerald-100 text-emerald-700', dot: 'bg-emerald-500' };
                case 'pending':
                case 'waiting_verification':
                    return { label: 'Menunggu', class: 'border-amber-200 bg-amber-100 text-amber-700', dot: 'bg-amber-500' };
                case 'rejected':
                    return { label: 'Ditolak', class: 'border-rose-200 bg-rose-100 text-rose-700', dot: 'bg-rose-500' };
                case 'failed':
                    return { label: 'Gagal', class: 'border-rose-200 bg-rose-100 text-rose-700', dot: 'bg-rose-500' };
                case 'expired':
                    return { label: 'Kedaluwarsa', class: 'border-gray-200 bg-gray-100 text-gray-600', dot: 'bg-gray-400' };
                default:
                    return { label: status ? String(status).replace(/_/g, ' ') : '-', class: 'border-gray-200 bg-gray-100 text-gray-600', dot: 'bg-gray-400' };
            }
        },

        async load() {
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch('/api/admin/reservations/pending', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat data (' + res.status + ')');
                const data = await res.json();
                this.reservations = data.data || [];
                this.totalPending = data.total_pending ?? this.reservations.length;
            } catch (e) {
                this.error = e.message || 'Gagal memuat data.';
            } finally {
                this.loading = false;
            }
        },

        async silentRefresh() {
            try {
                const res = await fetch('/api/admin/reservations/pending', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.reservations = data.data || [];
                this.totalPending = data.total_pending ?? this.reservations.length;
            } catch (e) {
                // silent refresh; abaikan kegagalan sementara
            }
        },

        openProof(r) {
            this.proofReservation = r;
            this.proofModalOpen = true;
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        },

        async verify(r) {
            if (!r || this.verifyingId) return;
            this.verifyingId = r.id;
            try {
                const res = await fetch('/api/admin/verify/' + r.id, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    this.reservations = this.reservations.filter(item => item.id !== r.id);
                    this.totalPending = Math.max(0, this.totalPending - 1);
                    this.proofModalOpen = false;
                    this.showToast('Pembayaran ' + r.order_code + ' berhasil diverifikasi. E-ticket dikirim.');
                } else {
                    this.showToast(data.message || 'Verifikasi gagal.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal. Coba lagi.', true);
            } finally {
                this.verifyingId = null;
            }
        },

        async reject(r) {
            if (!r || this.verifyingId) return;
            if (!confirm('Tolak pembayaran ' + r.order_code + '? Reservasi akan dibatalkan.')) return;
            this.verifyingId = r.id;
            try {
                const res = await fetch('/admin/payments/' + r.id + '/reject', {
                    method: 'PUT',
                    headers: {
                        'Accept': 'text/html',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                if (res.ok || res.redirected) {
                    this.reservations = this.reservations.filter(item => item.id !== r.id);
                    this.totalPending = Math.max(0, this.totalPending - 1);
                    this.proofModalOpen = false;
                    this.showToast('Pembayaran ' + r.order_code + ' ditolak.');
                } else {
                    this.showToast('Penolakan gagal.', true);
                }
            } catch (e) {
                this.showToast('Koneksi gagal. Coba lagi.', true);
            } finally {
                this.verifyingId = null;
            }
        },

        showToast(message, isError = false) {
            this.toast = { message, isError };
            setTimeout(() => { this.toast = { message: '', isError: false }; }, 4000);
        },
    };
}
</script>
@endsection
