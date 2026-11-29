@extends('layouts.app')

@section('title', 'Checkout')

@push('head')
<style>
    @keyframes coFadeUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes coFade {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .co-anim { opacity: 0; animation: coFadeUp .55s ease-out forwards; }
    .co-fade { animation: coFade .4s ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .co-anim, .co-fade { animation: none; opacity: 1; }
    }
</style>
@endpush

@section('content')
@php
    $payment = config('services.payment');
@endphp

<div x-data="checkoutPage(@js($orderCode ?? ''), @js(request()->query('unit_id')), @js(request()->query('tab')))" x-init="init()" class="mx-auto max-w-6xl">

    {{-- ============ SUCCESS STATE ============ --}}
    <div x-show="success" x-cloak class="co-anim mx-auto max-w-3xl">
        <div class="overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-xl shadow-emerald-900/5">
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-8 text-center text-white sm:px-8 sm:py-10">
                <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.15]"></div>
                <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-lime-400/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 left-0 h-56 w-56 rounded-full bg-teal-300/10 blur-3xl"></div>
                <div class="relative">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-lime-400/15 text-3xl ring-1 ring-lime-300/40">✅</span>
                    <p class="mt-4 text-[10px] font-bold uppercase tracking-[0.2em] text-lime-200">Pemesanan Berhasil</p>
                    <h1 class="mt-1 text-xl font-extrabold tracking-tight sm:text-2xl">Pesanan Berhasil Dibuat!</h1>
                    <p class="mx-auto mt-2 max-w-md text-sm text-emerald-100/85">Selesaikan pembayaran dan unggah bukti transfer. Anda akan diarahkan otomatis ke halaman pembayaran.</p>

                    <div class="mx-auto mt-5 inline-block min-w-[16rem] rounded-2xl border border-white/15 bg-white/10 px-5 py-4 text-left backdrop-blur sm:min-w-[20rem]">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-lime-200">Kode Pesanan</p>
                        <p class="mt-1 font-mono text-xl font-extrabold tracking-wide sm:text-2xl" x-text="success?.order_code"></p>
                        <p class="mt-3 text-[10px] font-semibold uppercase tracking-widest text-emerald-100/70">Total yang harus dibayar</p>
                        <p class="mt-0.5 text-xl font-extrabold text-lime-200 sm:text-2xl" x-text="formatIDR(lastTotal)"></p>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-7">
                <div class="flex items-center justify-center gap-2 rounded-xl bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-100">
                    <svg class="h-4 w-4 animate-spin text-amber-600" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    Mengarahkan ke halaman pembayaran...
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl border border-gray-200/80 bg-gray-50/60 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400">Metode Pembayaran</p>
                        <p class="mt-1 text-sm font-bold text-gray-800">Transfer ke rekening berikut</p>
                        <dl class="mt-3 space-y-2">
                            <div>
                                <dt class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Atas Nama</dt>
                                <dd class="text-sm font-bold text-gray-900">{{ config('services.payment.account_name') }}</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Nomor Rekening</dt>
                                <dd class="font-mono text-lg font-extrabold tracking-wider text-gray-900">{{ config('services.payment.account_number') }}</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Bank</dt>
                                <dd class="text-sm font-semibold text-gray-700">{{ config('services.payment.bank') }}</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-700">Konfirmasi &amp; Bantuan</p>
                        <p class="mt-1 text-sm leading-relaxed text-gray-700">Setelah transfer, unggah bukti dan/atau konfirmasi via WhatsApp:</p>
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', config('services.payment.whatsapp')) }}" target="_blank" rel="noopener"
                           class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800">
                            💬 WhatsApp {{ config('services.payment.whatsapp') }}
                        </a>
                        <p class="mt-3 text-[11px] leading-relaxed text-gray-500">Simpan <span class="font-mono font-bold text-gray-700">Kode Pesanan</span> untuk cek status pesanan.</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col justify-center gap-2.5 sm:flex-row">
                    <a :href="'/pembayaran/' + success?.order_code" @click="cancelAutoRedirect()"
                       class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">
                        Ke Halaman Pembayaran <span aria-hidden="true">→</span>
                    </a>
                    <button type="button" @click="resetAll()"
                            class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                        Buat Pesanan Lain
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ MAIN FLOW ============ --}}
    <div x-show="!success && !showPayment" x-cloak class="space-y-5 sm:space-y-6">

        {{-- Header --}}
        <section class="co-anim relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6">
            <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
            <div class="pointer-events-none absolute -right-16 -top-24 h-56 w-56 rounded-full bg-lime-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 right-24 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

            <div class="relative">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-lime-200 ring-1 ring-lime-300/30 backdrop-blur">
                            <span class="tech-dot h-2 w-2 rounded-full bg-lime-400"></span>
                            Pemesanan Real-time
                        </span>
                        <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl" x-text="ticketOnlyMode ? 'Tiket Masuk Teduh' : 'Checkout'"></h1>
                        <p class="mt-1 max-w-2xl text-sm leading-relaxed text-emerald-100/85" x-text="ticketOnlyMode ? 'Pilih tanggal kunjungan dan satu tiket masuk Teduh.' : 'Pilih unit atau tiket, isi data pemesan, lalu konfirmasi pesanan.'"></p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-[10px] font-semibold text-emerald-100/85">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 ring-1 ring-white/15 backdrop-blur"><span class="text-lime-300">⚡</span> Ketersediaan live</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 ring-1 ring-white/15 backdrop-blur"><span class="text-lime-300">🎫</span> E-ticket QR</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 ring-1 ring-white/15 backdrop-blur"><span class="text-lime-300">🔒</span> Aman</span>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-3 gap-2">
                    <div class="flex items-center gap-2 rounded-xl bg-white/10 px-2.5 py-2 ring-1 ring-white/15 backdrop-blur sm:px-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-lime-400 text-[11px] font-extrabold text-emerald-950">1</span>
                        <span class="text-[10px] font-bold leading-tight sm:text-xs">Pilih item</span>
                    </div>
                    <div class="flex items-center gap-2 rounded-xl bg-white/10 px-2.5 py-2 ring-1 ring-white/15 backdrop-blur sm:px-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/20 text-[11px] font-extrabold">2</span>
                        <span class="text-[10px] font-bold leading-tight sm:text-xs">Data pemesan</span>
                    </div>
                    <div class="flex items-center gap-2 rounded-xl bg-emerald-950/30 px-2.5 py-2 ring-1 ring-white/10 sm:px-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-[11px] font-extrabold text-emerald-100/70">3</span>
                        <span class="text-[10px] font-bold leading-tight text-emerald-100/60 sm:text-xs">Pembayaran</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Tabs --}}
        <div x-show="!ticketOnlyMode" x-cloak class="grid grid-cols-2 gap-2 rounded-2xl border border-gray-200/80 bg-white p-1.5 shadow-sm">
            <button type="button" @click="switchTab('unit')"
                    :class="tab === 'unit' ? 'bg-gradient-to-br from-emerald-700 to-emerald-900 text-white shadow-sm' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-800'"
                    class="flex items-center justify-center gap-2.5 rounded-xl px-3 py-2.5 text-left transition sm:py-3">
                <span class="text-xl leading-none">🏕️</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold sm:text-base">Unit / Sewa</span>
                    <span class="block text-[10px] font-medium opacity-70">Glamping, aula, alat</span>
                </span>
            </button>
            <button type="button" @click="switchTab('tiket')"
                    :class="tab === 'tiket' ? 'bg-gradient-to-br from-emerald-700 to-emerald-900 text-white shadow-sm' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-800'"
                    class="flex items-center justify-center gap-2.5 rounded-xl px-3 py-2.5 text-left transition sm:py-3">
                <span class="text-xl leading-none">🎫</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold sm:text-base">Tiket Masuk</span>
                    <span class="block text-[10px] font-medium opacity-70">Kunjungan harian</span>
                </span>
            </button>
        </div>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
            {{-- ============ LEFT COLUMN ============ --}}
            <div class="lg:col-span-7 flex flex-col gap-5">

                {{-- ============ TAB: UNIT / SEWA ============ --}}
                <div x-show="tab === 'unit'" x-cloak class="space-y-5">
                    <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-gray-100 px-4 py-3.5 sm:px-5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg ring-1 ring-emerald-100">🗓️</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-600">Langkah 1</p>
                                <h2 class="text-sm font-bold text-gray-900 sm:text-base">Pilih Tanggal &amp; Unit</h2>
                            </div>
                            <span class="hidden rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 sm:inline-flex">Real-time</span>
                        </div>

                        <div class="space-y-4 p-4 sm:p-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-gray-500">Pilih cepat:</span>
                                <button type="button" @click="setStayToday()" :class="(checkIn === todayStr) ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-emerald-300 hover:text-emerald-700'" class="rounded-full border px-3 py-1 text-xs font-semibold transition">Hari ini</button>
                                <button type="button" @click="setStayTomorrow()" :class="(checkIn === addDaysStr(todayStr, 1)) ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-emerald-300 hover:text-emerald-700'" class="rounded-full border px-3 py-1 text-xs font-semibold transition">Besok</button>
                                <button type="button" @click="setStayWeekend()" class="rounded-full border border-gray-200 bg-white px-3 py-1 text-xs font-semibold text-gray-700 transition hover:border-emerald-300 hover:text-emerald-700">Akhir pekan</button>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-gray-600">Check-in *</label>
                                    <input type="date" x-model="checkIn" :min="todayStr" @change="onCheckInChange()"
                                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                                </div>
                                <div x-show="!isPackagedUnit() || !selectedPackage" x-cloak>
                                    <label class="mb-1 block text-xs font-semibold text-gray-600">Check-out *</label>
                                    <input type="date" x-model="checkOut" :min="minCheckout" @change="ensureDatesValid(); fetchAvailability()"
                                           :class="dateInvalid ? 'border-rose-300 bg-rose-50/30 focus:border-rose-400 focus:ring-rose-400/30' : 'border-gray-200 bg-gray-50/60 focus:border-emerald-400 focus:bg-white focus:ring-emerald-400/30'"
                                           class="w-full rounded-xl border px-3.5 py-2.5 text-sm outline-none transition focus:ring-2">
                                </div>
                                <div x-show="isPackagedUnit() && selectedPackage" x-cloak class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Otomatis</p>
                                    <p class="mt-0.5 text-sm font-semibold leading-snug text-emerald-900">Mulai saat check-in/scan</p>
                                    <p class="mt-0.5 text-xs text-emerald-700">Durasi <span class="font-semibold" x-text="selectedPackage?.duration_hours"></span> jam (sesuai paket).</p>
                                </div>

                                <div x-show="!isPackagedUnit() || !selectedPackage" x-cloak>
                                    <label class="mb-1 block text-xs font-semibold text-gray-600">Jam Mulai <span class="font-normal text-gray-400">(estimasi)</span></label>
                                    <input type="time" x-model="checkInTime" @change="ensureDatesValid(); fetchAvailability()"
                                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                                    <p class="mt-1 text-[11px] text-gray-400">Aktual saat scan.</p>
                                </div>
                                <div x-show="!isPackagedUnit() || !selectedPackage" x-cloak>
                                    <label class="mb-1 block text-xs font-semibold text-gray-600">Jam Selesai <span class="font-normal text-gray-400">(estimasi)</span></label>
                                    <input type="time" x-model="checkOutTime" @change="ensureDatesValid(); fetchAvailability()"
                                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <p x-show="dateInvalid" x-cloak class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 ring-1 ring-rose-100">Jam/tanggal selesai harus setelah mulai.</p>
                                <p x-show="nights > 0 && !dateInvalid && !isPackagedUnit()" x-cloak class="text-xs text-gray-600">Durasi: <span class="font-bold text-emerald-800" x-text="nights"></span> malam (ketersediaan sesuai waktu aktual/paket).</p>
                                <p x-show="isPackagedUnit() && selectedPackage" x-cloak class="text-xs text-emerald-800">Paket: <span class="font-bold" x-text="selectedPackage?.name"></span> · <span class="font-bold" x-text="selectedPackage?.duration_hours"></span> jam, mulai saat scan.</p>
                            </div>

                            <div class="border-t border-gray-100 pt-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="mr-1 text-xs font-semibold text-gray-500">Tipe unit:</span>
                                    <template x-for="type in unitTypeFilters" :key="type.value">
                                        <button type="button" @click="setUnitType(type.value)"
                                                :class="unitType === type.value ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-emerald-300 hover:text-emerald-700'"
                                                class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition"
                                                x-text="type.label"></button>
                                    </template>
                                </div>

                                <div class="mt-4">
                                <div x-show="loadingUnits" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <template x-for="i in 4" :key="i">
                                        <div class="animate-pulse rounded-2xl border border-gray-100 p-4">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="h-9 w-9 rounded-xl bg-gray-100"></div>
                                                <div class="h-5 w-20 rounded-full bg-gray-100"></div>
                                            </div>
                                            <div class="mt-3 h-4 w-2/3 rounded bg-gray-100"></div>
                                            <div class="mt-2 h-3 w-1/3 rounded bg-gray-50"></div>
                                            <div class="mt-4 h-4 w-1/2 rounded bg-gray-100"></div>
                                        </div>
                                    </template>
                                </div>
                                <div x-show="unitsError" x-cloak class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                                    <span>⚠️</span><span x-text="unitsError"></span>
                                </div>
                                <div x-show="unitPrefillNotice" x-cloak class="mt-3 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                                    <span>ℹ️</span><span x-text="unitPrefillNotice"></span>
                                </div>

                                <div x-show="!loadingUnits && !unitsError" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <template x-for="unit in filteredUnits" :key="unit.id">
                                        <button type="button" @click="selectUnit(unit)"
                                                :disabled="(unit.available_slots ?? 0) <= 0"
                                                :class="[
                                                    (unit.available_slots ?? 0) <= 0 ? 'opacity-60 cursor-not-allowed' : '',
                                                    selectedUnit?.id === unit.id ? 'border-emerald-600 ring-2 ring-emerald-200 bg-emerald-50/60' : 'border-gray-200 bg-white hover:border-emerald-300 hover:shadow-sm'
                                                ]"
                                                class="relative rounded-2xl border-2 p-4 text-left transition">
                                            <div class="flex items-start justify-between gap-2">
                                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-teal-50 text-lg ring-1 ring-emerald-100" x-text="typeEmoji(unit.type)"></span>
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                                                      :class="unit.available_slots > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                                      x-text="(unit.type === 'glamping' || unit.type === 'aula') ? ((unit.available_slots > 0) ? (unit.available_slots + ' slot tersedia') : 'Penuh/terpakai') : (unit.available_slots > 0 ? (unit.available_slots + ' slot') : 'Penuh')"></span>
                                            </div>
                                            <h3 class="mt-2 pr-6 font-bold leading-snug text-gray-800" x-text="unit.name"></h3>
                                            <p class="mt-1 text-xs text-gray-500">Kapasitas <span x-text="unit.capacity"></span> orang</p>
                                            <p class="mt-3 font-extrabold text-emerald-700" x-show="unit.type !== 'glamping' && unit.type !== 'aula'" x-text="formatIDR(unit.price)"></p>
                                            <p class="mt-3 text-xs font-semibold text-emerald-800" x-show="unit.type === 'glamping' || unit.type === 'aula'" x-cloak>Harga mengikuti paket (jam mulai otomatis)</p>
                                            <span x-show="selectedUnit?.id === unit.id" x-cloak class="absolute right-3 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-full bg-emerald-600 text-[11px] font-bold text-white shadow-sm">✓</span>
                                        </button>
                                    </template>
                                </div>

                                <template x-if="selectedUnit && (selectedUnit.type === 'glamping' || selectedUnit.type === 'aula')">
                                    <div class="mt-4 space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h3 class="flex items-center gap-1.5 text-sm font-bold text-emerald-900">
                                                <span>📦</span>
                                                <span x-text="selectedUnit.type === 'aula' ? 'Pilih Paket Sewa Aula' : 'Pilih Paket Sewa Glamping'"></span>
                                            </h3>
                                            <span class="text-xs font-semibold" :class="(selectedUnit.type === 'glamping' ? glampingRemainingSlots : aulaRemainingSlots) > 0 ? 'text-emerald-800' : 'text-rose-700'"
                                                  x-text="(selectedUnit.type === 'glamping' ? glampingRemainingSlots : aulaRemainingSlots) !== null ? ('Sisa slot: ' + (selectedUnit.type === 'glamping' ? glampingRemainingSlots : aulaRemainingSlots)) : ''"></span>
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Paket</label>
                                            <select x-model="selectedPackageId" @change="onPackageChange()" class="w-full rounded-xl border border-emerald-200 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/30">
                                                <template x-for="pkg in (selectedUnit.type === 'aula' ? aulaPackages : glampingPackages)" :key="pkg.id">
                                                    <option :value="pkg.id" x-text="pkg.name + ' · ' + pkg.duration_hours + ' jam · ' + formatIDR(pkg.price)"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <template x-if="selectedPackage && selectedUnit?.type === 'glamping' && ((selectedPackage.includes||[]).length || (selectedPackage.facilities||[]).length || selectedPackage.requirements || selectedPackage.notes)">
                                            <div class="space-y-1.5 rounded-xl border border-emerald-100 bg-white/80 p-3 text-[11px] text-gray-700">
                                                <p x-show="(selectedPackage.includes||[]).length"><span class="font-semibold text-emerald-900">Include:</span> <span x-text="(selectedPackage.includes||[]).join(', ')"></span></p>
                                                <p x-show="(selectedPackage.facilities||[]).length"><span class="font-semibold text-emerald-900">Fasilitas:</span> <span x-text="(selectedPackage.facilities||[]).join(', ')"></span></p>
                                                <p x-show="selectedPackage.requirements"><span class="font-semibold text-emerald-900">Syarat:</span> <span x-text="selectedPackage.requirements"></span></p>
                                                <p x-show="selectedPackage.notes"><span class="font-semibold text-emerald-900">NB:</span> <span x-text="selectedPackage.notes"></span></p>
                                            </div>
                                        </template>
                                        <p class="text-[11px] leading-relaxed text-emerald-800">Jam mulai/selesai otomatis mengikuti waktu check-in (scan tiket) dan durasi paket.</p>
                                    </div>
                                </template>

                                <div x-show="!loadingUnits && !unitsError && checkIn && checkOut && !dateInvalid && filteredUnits.length === 0" x-cloak class="mt-3 rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-6 py-10 text-center">
                                    <p class="text-2xl">🏕️</p>
                                    <p class="mt-2 text-sm font-semibold text-gray-600">Tidak ada unit tersedia untuk tipe &amp; tanggal ini.</p>
                                    <p class="mt-1 text-xs text-gray-400">Coba ubah tanggal atau pilih tipe unit lain.</p>
                                </div>
                                <div x-show="!loadingUnits && !unitsError && (!checkIn || !checkOut)" x-cloak class="mt-3 rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-6 py-10 text-center">
                                    <p class="text-2xl">🗓️</p>
                                    <p class="mt-2 text-sm font-semibold text-gray-600">Pilih tanggal untuk melihat ketersediaan unit.</p>
                                </div>
                            </div>
                        </div>
                        </div>
                    </section>
                </div>

                {{-- ============ TAB: TIKET MASUK ============ --}}
                <div x-show="tab === 'tiket'" x-cloak class="space-y-5">
                    <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                        <div class="flex flex-col gap-3 border-b border-gray-100 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-lg ring-1 ring-amber-100">🎫</span>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-amber-600">Kunjungan Harian</p>
                                    <h2 class="text-sm font-bold text-gray-900 sm:text-base">Tiket Masuk</h2>
                                </div>
                            </div>
                            <div class="flex w-full items-center gap-2 sm:w-auto">
                                <label for="visit_date" class="shrink-0 text-xs font-semibold text-gray-600">Tanggal:</label>
                                <input id="visit_date" type="date" x-model="checkIn" :min="todayStr" @change="onVisitDateChange()"
                                       class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30 sm:w-auto">
                            </div>
                        </div>

                        <div class="space-y-4 p-4 sm:p-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-gray-500">Pilih cepat:</span>
                                <button type="button" @click="setVisitOffset(0)" :class="(checkIn === todayStr) ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-emerald-300 hover:text-emerald-700'" class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition">Hari ini</button>
                                <button type="button" @click="setVisitOffset(1)" :class="(checkIn === addDaysStr(todayStr, 1)) ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-emerald-300 hover:text-emerald-700'" class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition">Besok</button>
                                <button type="button" @click="setVisitWeekend()" class="rounded-full border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-emerald-300 hover:text-emerald-700">Akhir pekan ini</button>
                            </div>

                            <p x-show="checkIn" x-cloak class="rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                                Untuk kunjungan: <span class="font-bold" x-text="formatDateLong(checkIn)"></span> (berlaku 1 hari penuh).
                            </p>

                            <div x-show="loadingTickets" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <template x-for="i in 2" :key="i">
                                    <div class="animate-pulse overflow-hidden rounded-2xl border border-gray-100">
                                        <div class="h-28 bg-gray-100"></div>
                                        <div class="space-y-2 p-4">
                                            <div class="h-4 w-2/3 rounded bg-gray-100"></div>
                                            <div class="h-3 w-1/3 rounded bg-gray-50"></div>
                                            <div class="h-9 w-full rounded-lg bg-gray-100"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" x-show="!loadingTickets">
                                <template x-for="ticket in tickets" :key="ticket.id">
                                    <div class="co-fade flex flex-col overflow-hidden rounded-2xl border border-gray-200/80 bg-white transition hover:border-emerald-300 hover:shadow-md">
                                        <div class="relative h-32 cursor-pointer overflow-hidden bg-gradient-to-br from-amber-100 via-amber-50 to-emerald-50" @click="openDetail(ticket, 'tiket')" title="Lihat detail tiket">
                                            <template x-if="ticket.images?.length">
                                                <img :src="ticket.images?.[0]?.url" :alt="ticket.name" class="h-full w-full object-cover transition duration-500 hover:scale-105">
                                            </template>
                                            <div x-show="!ticket.images?.length" x-cloak class="absolute inset-0 flex items-center justify-center text-4xl">🎫</div>
                                            <span x-show="ticket.images?.length > 1" x-cloak class="absolute bottom-2 right-2 rounded-full bg-black/55 px-1.5 py-0.5 text-[10px] font-bold text-white">📷 <span x-text="ticket.images.length"></span></span>
                                        </div>
                                        <div class="flex flex-1 flex-col p-4">
                                            <h3 class="cursor-pointer font-bold leading-snug text-gray-800 hover:text-emerald-700" @click="openDetail(ticket, 'tiket')" x-text="ticket.name"></h3>
                                            <button type="button" @click="openDetail(ticket, 'tiket')" class="mt-1 self-start text-[11px] font-semibold text-emerald-700 hover:underline">🔍 Detail &amp; Foto</button>
                                            <div class="mt-2 flex items-center justify-between gap-2">
                                                <p class="text-base font-extrabold text-emerald-700" x-text="formatIDR(ticket.price)"></p>
                                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                                      :class="ticket.stock > 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-100'"
                                                      x-text="ticket.stock > 0 ? ('Stok: ' + ticket.stock) : 'Habis'"></span>
                                            </div>
                                            <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                                                <span class="rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">1 tiket masuk</span>
                                                <button type="button" @click="addTicket(ticket)" :disabled="ticket.stock <= 0"
                                                        :class="ticket.stock <= 0 ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-emerald-700 text-white shadow-sm hover:bg-emerald-800'"
                                                        class="rounded-lg px-4 py-2.5 text-xs font-bold transition">
                                                    Tambah
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div x-show="!loadingTickets && tickets.length === 0" x-cloak class="rounded-2xl border border-dashed border-gray-200 bg-gray-50 px-6 py-10 text-center">
                                <p class="text-2xl">🎫</p>
                                <p class="mt-2 text-sm font-semibold text-gray-600">Belum ada tiket masuk tersedia.</p>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- UMKM / Add-on --}}
                <section x-show="tab === 'unit'" x-cloak class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-4 py-3.5 sm:px-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-lime-50 text-lg ring-1 ring-lime-100">🛒</span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-widest text-lime-600">Pelengkap Liburan</p>
                                <h2 class="text-sm font-bold text-gray-900 sm:text-base">UMKM &amp; Add-on</h2>
                            </div>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold text-gray-500">Opsional</span>
                    </div>

                    <div class="p-4 sm:p-5">
                        <div x-show="loadingAddons" x-cloak class="flex gap-3 overflow-hidden">
                            <template x-for="i in 3" :key="i">
                                <div class="w-40 shrink-0 animate-pulse rounded-2xl border border-gray-100 sm:w-44">
                                    <div class="h-20 rounded-t-2xl bg-gray-100"></div>
                                    <div class="space-y-2 p-3">
                                        <div class="h-3 w-3/4 rounded bg-gray-100"></div>
                                        <div class="h-3 w-1/3 rounded bg-gray-50"></div>
                                        <div class="h-8 w-full rounded-lg bg-gray-100"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2">
                            <template x-for="addon in addons" :key="addon.id">
                                <div class="co-fade flex w-40 shrink-0 snap-start flex-col overflow-hidden rounded-2xl border border-gray-200/80 bg-white transition hover:border-emerald-300 hover:shadow-md sm:w-44">
                                    <div class="relative h-20 cursor-pointer overflow-hidden bg-gradient-to-br from-amber-100 via-amber-50 to-emerald-50" @click="openDetail(addon, 'addon')" title="Lihat detail produk">
                                        <template x-if="addon.images?.length">
                                            <img :src="addon.images?.[0]?.url" :alt="addon.name" class="h-full w-full object-cover">
                                        </template>
                                        <div x-show="!addon.images?.length" x-cloak class="absolute inset-0 flex items-center justify-center text-2xl" x-text="categoryEmoji(addon.category)"></div>
                                        <span x-show="addon.images?.length > 1" x-cloak class="absolute bottom-1 right-1 rounded-full bg-black/55 px-1.5 py-0.5 text-[9px] font-bold text-white">📷 <span x-text="addon.images.length"></span></span>
                                    </div>
                                    <div class="flex flex-1 flex-col p-3">
                                        <h3 class="line-clamp-2 min-h-[2.5rem] cursor-pointer text-sm font-semibold leading-snug text-gray-800 hover:text-emerald-700" @click="openDetail(addon, 'addon')" x-text="addon.name"></h3>
                                        <button type="button" @click="openDetail(addon, 'addon')" class="mt-0.5 self-start text-left text-[11px] font-semibold text-emerald-700 hover:underline">🔍 Detail &amp; Foto</button>
                                        <p class="mt-1.5 text-sm font-bold text-emerald-700" x-text="formatIDR(addon.price)"></p>
                                        <button type="button" @click="addToCart(addon)" :disabled="addon.stock <= 0"
                                                :class="addon.stock <= 0 ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                                                class="mt-2 w-full rounded-lg py-2.5 text-xs font-bold transition">
                                            <span x-text="addon.stock <= 0 ? 'Habis' : '+ Tambah'"></span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="!loadingAddons && addons.length === 0" x-cloak class="py-6 text-sm text-gray-400">Belum ada produk UMKM.</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ============ RIGHT COLUMN: Ringkasan & Pembayaran ============ --}}
                <aside class="space-y-4 lg:col-span-5 lg:sticky lg:top-[72px]">
                <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
                    <div class="relative overflow-hidden bg-gradient-to-br from-emerald-800 via-emerald-900 to-emerald-950 px-4 py-4 text-white sm:px-5">
                        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
                        <div class="pointer-events-none absolute -right-10 -top-14 h-40 w-40 rounded-full bg-lime-400/20 blur-2xl"></div>
                        <div class="relative flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-lg ring-1 ring-white/15">🧾</span>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-lime-200">Langkah 2</p>
                                    <h2 class="text-base font-extrabold leading-tight">Ringkasan Pesanan</h2>
                                </div>
                            </div>
                            <span class="rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold text-white ring-1 ring-white/15 backdrop-blur" x-text="itemCount + ' item'"></span>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5">
                        <div x-show="itemCount === 0" x-cloak class="px-2 py-8 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl ring-1 ring-emerald-100">🧺</span>
                            <p class="mt-3 text-sm font-bold text-gray-700">Belum ada item dipilih</p>
                            <p class="mt-1 text-xs leading-relaxed text-gray-500" x-text="ticketOnlyMode ? 'Pilih satu tiket masuk untuk melanjutkan.' : 'Pilih unit, tiket, atau add-on UMKM untuk melanjutkan pemesanan.'"></p>
                        </div>

                        <div x-show="itemCount > 0" x-cloak class="space-y-4">
                            <template x-if="tab === 'unit' && selectedUnit">
                                <div class="flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3.5">
                                    <span class="mt-0.5 shrink-0 text-2xl leading-none" x-text="typeEmoji(selectedUnit.type)"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold leading-snug text-gray-800" x-text="selectedUnit.name"></p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-gray-600" x-show="!(isPackagedUnit() && selectedPackage)"><span x-text="nights"></span> malam × <span x-text="formatIDR(selectedUnit.price)"></span></p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-gray-600" x-show="isPackagedUnit() && selectedPackage" x-cloak x-text="selectedPackage ? (selectedPackage.name + ' · ' + selectedPackage.duration_hours + ' jam') : ''"></p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-bold text-emerald-800" x-text="formatIDR(unitSubtotal)"></p>
                                        <button type="button" @click="selectedUnit = null" class="mt-1 text-xs font-medium text-rose-500 hover:text-rose-700">Hapus</button>
                                    </div>
                                </div>
                            </template>

                            <ul class="space-y-3">
                                <template x-for="item in visibleCart" :key="item.id">
                                    <li class="flex items-start gap-3 border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                                        <span class="mt-0.5 shrink-0 text-xl leading-none" x-text="categoryEmoji(item.category)"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold leading-snug text-gray-800" x-text="item.name"></p>
                                            <p class="mt-0.5 text-xs text-gray-500" x-text="formatIDR(item.price) + ' / item'"></p>
                                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                                <span x-show="item.category === 'tiket_masuk'" x-cloak class="rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800">1 tiket</span>
                                                <div x-show="item.category !== 'tiket_masuk'" class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 text-xs">
                                                    <button type="button" class="h-8 w-8 text-gray-600 transition hover:text-emerald-700" @click="decCart(item)" aria-label="Kurangi">−</button>
                                                    <span class="w-7 text-center font-semibold text-gray-800" x-text="item.qty"></span>
                                                    <button type="button" class="h-8 w-8 text-gray-600 transition hover:text-emerald-700" @click="incCart(item)" aria-label="Tambah">+</button>
                                                </div>
                                                <button type="button" @click="removeCart(item)" class="px-1 text-xs font-semibold text-rose-500 hover:text-rose-700">Hapus</button>
                                            </div>
                                        </div>
                                        <div class="shrink-0 pt-0.5 text-right">
                                            <p class="text-sm font-bold text-gray-800" x-text="formatIDR(item.price * item.qty)"></p>
                                        </div>
                                    </li>
                                </template>
                            </ul>

                            <div class="space-y-2 border-t border-gray-100 pt-4 text-sm">
                                <div x-show="tab === 'unit'" class="flex justify-between gap-3 text-gray-600"><span>Subtotal Unit</span><span class="font-medium tabular-nums text-gray-800" x-text="formatIDR(unitSubtotal)"></span></div>
                                <div class="flex justify-between gap-3 text-gray-600"><span x-text="ticketOnlyMode ? 'Subtotal Tiket Masuk' : 'Subtotal Tiket & Add-on'"></span><span class="font-medium tabular-nums text-gray-800" x-text="formatIDR(cartSubtotal)"></span></div>
                            </div>

                            <div class="rounded-xl bg-gradient-to-br from-emerald-700 to-emerald-900 px-4 py-3 text-white shadow-sm">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="text-[10px] font-bold uppercase tracking-widest text-emerald-100/80">Total Pembayaran</span>
                                    <span class="text-xl font-extrabold tabular-nums text-lime-200 sm:text-2xl" x-text="formatIDR(grandTotal)"></span>
                                </div>
                                <p class="mt-1 text-[10px] text-emerald-100/60" x-text="ticketOnlyMode ? 'Harga untuk satu tiket masuk Teduh.' : 'Sudah mencakup unit, tiket, dan add-on yang dipilih.'"></p>
                            </div>
                        </div>

                        <button type="button" @click="openPayModal()" :disabled="!canOpenPayModal"
                                :class="!canOpenPayModal ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-emerald-700 text-white shadow-lg shadow-emerald-700/20 hover:bg-emerald-800 active:bg-emerald-900'"
                                class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl py-3.5 text-sm font-bold transition sm:text-base">
                            <span x-text="itemCount > 0 ? 'Lanjut ke Pembayaran — ' + formatIDR(grandTotal) : 'Lanjut ke Pembayaran'"></span>
                        </button>
                        <p x-show="!canOpenPayModal" x-cloak class="mt-2.5 px-1 text-center text-[11px] font-medium leading-relaxed text-amber-700">
                            <span x-text="tab === 'unit' ? ((selectedUnit && (selectedUnit.type === 'glamping' || selectedUnit.type === 'aula')) ? 'Pilih tanggal, paket, dan unit terlebih dahulu.' : 'Pilih tanggal dan unit terlebih dahulu.') : 'Pilih tanggal kunjungan dan item terlebih dahulu.'"></span>
                        </p>
                        <p class="mt-2 text-center text-[11px] leading-relaxed text-gray-500">Isi data pemesan &amp; pilih metode bayar pada langkah berikutnya.</p>

                        <div class="mt-4 flex items-center justify-center gap-3 border-t border-gray-100 pt-3 text-[10px] font-semibold text-gray-400">
                            <span>🔒 Pembayaran aman</span>
                            <span class="h-1 w-1 rounded-full bg-gray-300"></span>
                            <span>🎫 E-ticket QR</span>
                            <span class="h-1 w-1 rounded-full bg-gray-300"></span>
                            <span>⚡ Real-time</span>
                        </div>
                    </div>
                </section>

                <div class="flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-lg shadow-sm ring-1 ring-emerald-100">💬</span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-emerald-900">Butuh bantuan?</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-emerald-800/80">Tim kami siap membantu proses reservasi Anda.</p>
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', config('services.payment.whatsapp')) }}" target="_blank" rel="noopener"
                           class="mt-2 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline">
                            Chat WhatsApp →
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    {{-- ============ LANGKAH 3: PEMBAYARAN (dipadukan dari halaman /pembayaman) ============ --}}
    <div x-show="showPayment" x-cloak class="space-y-5 sm:space-y-6">

        {{-- Hero Langkah 3 --}}
        <section class="co-anim relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6">
            <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.15]"></div>
            <div class="relative flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.18em] text-lime-200 ring-1 ring-lime-300/30">
                        Langkah 3 · Pembayaran
                    </span>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Pembayaran</h1>
                    <p class="mt-1 max-w-xl text-sm text-emerald-100/85">Pilih metode bayar, unggah bukti transfer, dan selesaikan pemesanan.</p>
                </div>
                <div class="flex flex-wrap items-stretch gap-2">
                    <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10 text-sm">🧾</span>
                        <span class="leading-tight">
                            <span class="block text-[9px] font-bold uppercase tracking-widest text-emerald-100/70">Status</span>
                            <span class="block text-sm font-extrabold tabular-nums" x-text="statusLabel(status)"></span>
                        </span>
                    </span>
                </div>
            </div>
        </section>

        {{-- Ringkasan pesanan --}}
        <section class="co-anim overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-gray-100 px-4 py-3.5 sm:px-5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg ring-1 ring-emerald-100">🧾</span>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-600">Ringkasan Pesanan</p>
                    <h2 class="text-sm font-bold text-gray-900 sm:text-base">Data &amp; Detail</h2>
                </div>
            </div>
            <div class="space-y-3 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-emerald-50/70 px-3 py-2.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Kode Pesanan</span>
                        <span class="truncate font-mono text-sm font-extrabold text-emerald-800" x-text="reservation?.order_code"></span>
                    </div>
                    <button type="button" @click="copyCode()"
                            class="shrink-0 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50">
                        <span x-text="copied ? '✓ Tersalin' : '📋 Salin'"></span>
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Nama Tamu</p><p class="font-semibold text-gray-800" x-text="reservation?.visitor_name || '-'"></p></div>
                    <div><p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">WhatsApp</p><p class="text-gray-800" x-text="formatWa(reservation?.visitor_whatsapp)"></p></div>
                    <div><p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Unit / Tiket</p><p class="font-semibold text-gray-800" x-text="reservation?.unit_name || 'Tiket Masuk'"></p></div>
                    <div><p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Total</p><p class="text-xl font-extrabold text-emerald-800" x-text="formatIDR(reservation?.total_price)"></p></div>
                </div>
                <ul class="divide-y divide-gray-100">
                    <template x-for="addon in reservation?.addons ?? []" :key="addon.product_name">
                        <li class="flex justify-between gap-3 py-2 text-sm">
                            <span class="text-gray-600"><span x-text="addon.quantity"></span>× <span x-text="addon.product_name"></span></span>
                            <span class="text-gray-800" x-text="formatIDR(addon.price * addon.quantity)"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </section>

        {{-- Status: waiting_verification --}}
        <section x-show="status === 'waiting_verification'" x-cloak class="co-anim rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
            <p class="font-bold">Bukti pembayaran sudah dikirim</p>
            <p class="mt-0.5">Admin sedang memverifikasi. E-tiket dikirim ke WhatsApp setelah disetujui.</p>
        </section>

        {{-- Status: paid/confirmed --}}
        <section x-show="status === 'paid' || status === 'confirmed'" x-cloak class="co-anim rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-800">
            <p class="font-bold">Pembayaran Terverifikasi!</p>
            <p class="mt-0.5">E-tiket akan dikirim ke WhatsApp. Simpan kode pesanan ini untuk check-in.</p>
        </section>

        {{-- Status: expired/failed --}}
        <section x-show="status === 'expired' || status === 'failed'" x-cloak class="co-anim rounded-2xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-800">
            <p class="font-bold">Pembayaran Belum Berhasil / Kedaluwarsa</p>
            <p class="mt-0.5">Anda tetap dapat melanjutkan dengan Transfer Manual (unggah bukti) sebagai fallback.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" @click="setPayMode('manual')" class="rounded-full border border-rose-300 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Transfer Manual</button>
                <button type="button" @click="loadOrder()" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">Muat Ulang</button>
            </div>
        </section>

        {{-- Status: cancelled --}}
        <section x-show="status === 'cancelled'" x-cloak class="co-anim rounded-2xl border border-gray-200 bg-gray-50 p-5 text-sm text-gray-600">
            <p class="font-bold">Reservasi Dibatalkan</p>
            <p class="mt-0.5">Silakan buat pesanan baru dari halaman utama.</p>
        </section>

        {{-- Pay error --}}
        <div x-show="payError" x-cloak class="co-anim flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <span class="shrink-0">⚠️</span><span x-text="payError"></span>
        </div>

        {{-- Metode: Transfer Manual + Upload Bukti --}}
        <section x-show="!isPaid() && status !== 'cancelled' && status !== 'expired' && status !== 'failed'" x-cloak class="co-anim space-y-4">
            <div class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-600">Pilih Metode Pembayaran</p>
                    <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-100">1</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" @click="setPayMode('manual')"
                            :class="payMode === 'manual' ? 'bg-emerald-700 text-white ring-2 ring-emerald-200' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-emerald-50'"
                            class="flex flex-col items-center justify-center gap-1 rounded-xl px-3 py-3 text-xs font-bold transition">🏦 Transfer Manual</button>
                    <button type="button" @click="setPayMode('instant')" :disabled="!gateway.enabled"
                            :class="!gateway.enabled ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : (payMode === 'instant' ? 'bg-emerald-700 text-white ring-2 ring-emerald-200' : 'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-emerald-50')"
                            class="flex flex-col items-center justify-center gap-1 rounded-xl px-3 py-3 text-xs font-bold transition">⚡ Instan (Midtrans)</button>
                </div>
                <p x-show="!gateway.enabled" x-cloak class="mt-2 text-[11px] text-amber-700">Pembayaran instan (QRIS/e‑wallet/VA) akan tersedia saat Midtrans diaktifkan. Silakan gunakan Transfer Manual sekarang.</p>
            </div>

            <div x-show="payMode === 'manual'" x-cloak class="rounded-2xl border border-gray-200/80 bg-white p-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg ring-1 ring-emerald-100">🏦</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-gray-400">Bank</p>
                        <p class="font-extrabold text-gray-900" x-text="manualInfo.bank"></p>
                        <p class="text-[10px] text-gray-500 mt-0.5">a.n.</p>
                        <p class="font-mono font-extrabold tracking-wider text-gray-900" x-text="manualInfo.account_number"></p>
                        <a :href="'https://wa.me/' + String(manualInfo.whatsapp||'').replace(/\D/g,'')" target="_blank" rel="noopener"
                           class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline">
                            💬 Konfirmasi via WhatsApp
                        </a>
                    </div>
                    <button type="button" @click="copyAccount(manualInfo.account_number)"
                            class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-600 transition hover:bg-gray-50">
                        <span x-text="copiedAccount ? '✓ Tersalin' : '📋 Salin'"></span>
                    </button>
                </div>
            </div>

            <div class="rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50/60 p-4" :class="filePreview ? 'border-solid' : ''">
                <template x-if="filePreview">
                    <img :src="filePreview" alt="Bukti transfer" class="w-full max-h-56 object-contain bg-gray-50">
                </template>
                <template x-if="!filePreview">
                    <label class="flex flex-col items-center justify-center gap-2 py-8 cursor-pointer transition hover:bg-gray-50">
                        <span class="text-3xl">🧾</span>
                        <span class="text-sm font-semibold text-gray-600">Klik untuk pilih foto bukti</span>
                        <span class="text-xs text-gray-400">Format JPG/PNG, maksimal 2 MB (diverifikasi admin)</span>
                        <input type="file" accept="image/*" class="sr-only" @change="pickFile($event)">
                    </label>
                </template>
            </div>
            <div x-show="filePreview" class="mt-3 flex items-center justify-between gap-2">
                <span class="text-xs text-gray-600 truncate" x-text="fileName"></span>
                <button type="button" @click="clearFile()" class="text-xs font-semibold text-rose-500 hover:text-rose-700">Ganti</button>
            </div>
            <p x-show="uploadError" x-cloak class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-600" x-text="uploadError"></p>
            <button type="button" @click="upload()" :disabled="!selectedFile || uploading"
                    :class="!selectedFile || uploading ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-emerald-700 text-white shadow-lg shadow-emerald-700/20 hover:bg-emerald-800'"
                    class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl py-3.5 text-sm font-bold transition">
                <svg x-show="uploading" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                <span x-text="uploading ? 'Mengirim...' : '📤 Kirim Bukti Sekarang'"></span>
            </button>
        </section>

        {{-- Instan (Midtrans) --}}
        <section x-show="payMode === 'instant' && gateway.enabled && status === 'pending'" x-cloak class="co-anim space-y-3">
            <div class="rounded-2xl border border-gray-200/80 bg-white p-4">
                <p class="text-sm font-bold text-gray-900">Bayar Otomatis</p>
                <p class="text-xs text-gray-500 mt-1">QRIS, GoPay, ShopeePay, atau Virtual Account. Konfirmasi instan.</p>
            </div>
            <button @click="payInstant()" :disabled="paying"
                    :class="paying ? 'bg-gray-200 text-gray-400 cursor-wait' : 'bg-emerald-700 text-white shadow-lg shadow-emerald-700/20'"
                    class="w-full flex items-center justify-center gap-2 rounded-xl py-3.5 text-sm font-bold transition">
                <svg x-show="paying" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                <span x-text="paying ? 'Memproses...' : '⚡ Bayar Sekarang (QRIS/VA/E-Wallet)'"></span>
            </button>
            <p class="text-[11px] text-gray-400 text-center">Setelah bayar, status diperbarui otomatis (muat ulang halaman bila perlu).</p>
        </section>
    </div>

    {{-- ===== Detail produk publik: galeri foto (mendukung 3+ gambar) ===== --}}
    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" @keydown.escape.window="closeDetail()">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeDetail()"></div>
        <div x-show="detailOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
             class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:max-w-lg sm:rounded-2xl">
            <div class="relative shrink-0 overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-lime-200" x-text="categoryLabel(detailProduct?.category)"></p>
                        <h3 class="mt-0.5 font-extrabold leading-snug" x-text="detailProduct?.name ?? ''"></h3>
                    </div>
                    <button type="button" @click="closeDetail()" aria-label="Tutup detail"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="overflow-y-auto">
                <div class="relative bg-gradient-to-br from-amber-50 to-emerald-50">
                    <div class="relative flex aspect-[4/3] items-center justify-center overflow-hidden">
                        <template x-if="detailImages.length">
                            <img :src="detailImages[detailImageIndex]?.url" :alt="detailProduct?.name"
                                 class="h-full w-full object-contain">
                        </template>
                        <div x-show="detailImages.length === 0" x-cloak class="text-6xl" x-text="categoryEmoji(detailProduct?.category)"></div>
                    </div>

                    <button type="button" x-show="detailImages.length > 1" x-cloak @click.stop="prevDetailImage()" aria-label="Foto sebelumnya"
                            class="absolute left-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl leading-none text-gray-700 shadow-md transition hover:bg-white">‹</button>
                    <button type="button" x-show="detailImages.length > 1" x-cloak @click.stop="nextDetailImage()" aria-label="Foto berikutnya"
                            class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl leading-none text-gray-700 shadow-md transition hover:bg-white">›</button>

                    <span x-show="detailImages.length > 1" x-cloak
                          class="absolute right-2 top-2 rounded-full bg-black/55 px-2 py-0.5 text-[11px] font-bold text-white"
                          x-text="(detailImageIndex + 1) + ' / ' + detailImages.length"></span>
                </div>

                <div x-show="detailImages.length > 1" x-cloak class="flex gap-2 overflow-x-auto border-b border-gray-100 px-5 py-3">
                    <template x-for="(img, i) in detailImages" :key="img.id">
                        <button type="button" @click="detailImageIndex = i"
                                :class="i === detailImageIndex ? 'border-transparent opacity-100 ring-2 ring-emerald-600' : 'border-gray-200 opacity-60 hover:opacity-100'"
                                class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border bg-gray-50 transition">
                            <img :src="img.url" :alt="img.alt || detailProduct?.name" class="h-full w-full object-cover">
                        </button>
                    </template>
                </div>

                <div class="space-y-3 px-5 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xl font-extrabold text-emerald-800" x-text="formatIDR(detailProduct?.price)"></p>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold"
                              :class="(detailProduct?.stock ?? 0) > 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-100'"
                              x-text="(detailProduct?.stock ?? 0) > 0 ? ('Stok: ' + detailProduct.stock) : 'Habis'"></span>
                    </div>

                    <div x-show="detailKind === 'tiket'" class="flex items-center justify-between rounded-xl border border-gray-200/80 bg-gray-50/60 px-3 py-2.5">
                        <span class="text-sm text-gray-600">Jumlah tiket</span>
                        <div class="flex items-center rounded-lg border border-gray-200 bg-white">
                            <span class="px-3 py-1.5 font-semibold text-emerald-800">1 tiket</span>
                        </div>
                    </div>

                    <p x-show="detailImages.length > 1" class="text-xs text-gray-500">📷 <span x-text="detailImages.length"></span> foto tersedia — klik thumbnail atau tombol ‹ › untuk melihat sisanya.</p>
                    <p x-show="detailImages.length === 1" class="text-xs text-gray-500">📷 Hanya 1 foto tersedia untuk produk ini.</p>
                    <p x-show="detailImages.length === 0" x-cloak class="text-xs text-gray-500">Belum ada foto untuk produk ini.</p>
                </div>
            </div>

            <div class="flex shrink-0 gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-4">
                <button type="button" @click="closeDetail()"
                        class="flex-1 rounded-xl border border-gray-200 bg-white py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-100">Tutup</button>
                <button type="button" @click="detailAdd()" :disabled="(detailProduct?.stock ?? 0) <= 0"
                        :class="(detailProduct?.stock ?? 0) <= 0 ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-emerald-700 text-white hover:bg-emerald-800'"
                        class="flex-[2] rounded-xl py-3 text-sm font-bold transition"
                        x-text="(detailProduct?.stock ?? 0) <= 0 ? 'Stok Habis' : 'Tambah ke Keranjang'"></button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi & Data Pemesan --}}
    <div x-show="payModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" @keydown.escape.window="closePayModal()">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closePayModal()"></div>
        <div x-show="payModalOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
             class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:max-w-lg sm:rounded-2xl">
            <div class="relative shrink-0 overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-lime-200">Langkah 2 · Konfirmasi</p>
                        <h3 class="mt-0.5 font-extrabold leading-snug">Data Pemesan &amp; Ringkasan</h3>
                    </div>
                    <button type="button" @click="closePayModal()" aria-label="Tutup" :disabled="sending"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white disabled:opacity-50">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-4">
                <div class="space-y-2 rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-800">Ringkasan Pesanan</p>
                    <template x-if="tab === 'unit' && selectedUnit">
                        <div class="flex items-start justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold leading-snug text-gray-800"><span x-text="typeEmoji(selectedUnit.type)"></span> <span x-text="selectedUnit.name"></span></p>
                                <p class="mt-0.5 text-xs text-gray-600" x-show="!(isPackagedUnit() && selectedPackage)" x-text="nights + ' malam × ' + formatIDR(selectedUnit.price)"></p>
                                <p class="mt-0.5 text-xs text-gray-600" x-show="isPackagedUnit() && selectedPackage" x-cloak x-text="selectedPackage ? (selectedPackage.name + ' · ' + selectedPackage.duration_hours + ' jam') : ''"></p>
                            </div>
                            <span class="shrink-0 font-bold text-gray-800" x-text="formatIDR(unitSubtotal)"></span>
                        </div>
                    </template>
                    <template x-for="item in visibleCart" :key="'m'+item.id">
                        <div class="flex items-start justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-medium leading-snug text-gray-800" x-text="item.name"></p>
                                <p class="text-xs text-gray-500" x-text="item.qty + ' × ' + formatIDR(item.price)"></p>
                            </div>
                            <span class="shrink-0 font-semibold text-gray-800" x-text="formatIDR(item.price * item.qty)"></span>
                        </div>
                    </template>
                    <div class="mt-1 space-y-1 border-t border-emerald-200/70 pt-2 text-sm">
                        <div x-show="tab === 'unit'" class="flex justify-between text-gray-600"><span>Subtotal Unit</span><span class="tabular-nums" x-text="formatIDR(unitSubtotal)"></span></div>
                        <div class="flex justify-between text-gray-600"><span x-text="ticketOnlyMode ? 'Subtotal Tiket Masuk' : 'Subtotal Tiket & Add-on'"></span><span class="tabular-nums" x-text="formatIDR(cartSubtotal)"></span></div>
                        <div class="flex items-baseline justify-between rounded-lg bg-white/70 px-3 py-2 ring-1 ring-emerald-100">
                            <span class="font-bold text-gray-900">Total Bayar</span>
                            <span class="text-xl font-extrabold tabular-nums text-emerald-800" x-text="formatIDR(grandTotal)"></span>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h4 class="flex items-center gap-2 text-sm font-bold text-gray-900"><span>👤</span><span>Data Pemesan</span></h4>
                        <span class="rounded-full border border-amber-100 bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-700">Wajib diisi</span>
                    </div>
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label for="m_visitor_name" class="mb-1 block text-xs font-semibold text-gray-600">Nama Lengkap *</label>
                            <input id="m_visitor_name" type="text" x-model="visitorName" placeholder="Budi Santoso"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                        </div>
                        <div>
                            <label for="m_visitor_whatsapp" class="mb-1 block text-xs font-semibold text-gray-600">No. WhatsApp *</label>
                            <input id="m_visitor_whatsapp" type="tel" inputmode="numeric" x-model="visitorWhatsapp" @input="sanitizeWhatsapp()"
                                   placeholder="081234567890"
                                   class="w-full rounded-xl border px-3.5 py-2.5 text-sm outline-none transition focus:ring-2"
                                   :class="visitorWhatsapp && !whatsappValid ? 'border-rose-300 bg-rose-50/30 focus:border-rose-400 focus:ring-rose-400/30' : 'border-gray-200 bg-gray-50/60 focus:border-emerald-400 focus:bg-white focus:ring-emerald-400/30'">
                            <p class="mt-1 text-[11px] leading-snug text-gray-500" x-show="!visitorWhatsapp || whatsappValid">E-tiket QR dikirim ke nomor ini.</p>
                            <p class="mt-1 text-[11px] font-medium leading-snug text-rose-600" x-show="visitorWhatsapp && !whatsappValid" x-cloak x-text="whatsappError()"></p>
                        </div>
                        <div>
                            <label for="m_visitor_email" class="mb-1 block text-xs font-semibold text-gray-600">Email <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input id="m_visitor_email" type="email" x-model="visitorEmail" placeholder="nama@email.com"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3.5 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                        </div>
                    </div>
                </div>

                <div x-show="errorMessage" x-cloak class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-relaxed text-rose-700">
                    <span class="shrink-0">⚠️</span><span x-text="errorMessage"></span>
                </div>
                <p class="text-[11px] leading-relaxed text-gray-500">Setelah ini Anda memilih metode bayar (instan atau transfer manual &amp; unggah bukti). E-tiket QR keluar setelah pembayaran terverifikasi.</p>
            </div>

            <div class="flex shrink-0 flex-col gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-4 sm:flex-row">
                <button type="button" @click="closePayModal()" :disabled="sending"
                        class="rounded-xl border border-gray-200 bg-white py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 disabled:opacity-50 sm:flex-1">Batal</button>
                <button type="button" @click="submit()" :disabled="!canSubmit || sending"
                        :class="!canSubmit || sending ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-emerald-700 text-white shadow-lg shadow-emerald-700/20 hover:bg-emerald-800 active:bg-emerald-900'"
                        class="flex items-center justify-center gap-2 rounded-xl py-3 text-sm font-bold transition sm:flex-[2] sm:text-base">
                    <svg x-show="sending" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="sending ? 'Memproses...' : 'Bayar Sekarang — ' + formatIDR(grandTotal)"></span>
                </button>
            </div>
            <p x-show="!canSubmit && !sending" x-cloak class="-mt-1 px-5 pb-4 text-center text-[11px] font-medium leading-relaxed text-amber-700">Lengkapi Nama &amp; nomor WhatsApp yang valid untuk melanjutkan.</p>
        </div>
    </div>

    {{-- Modal checkout lama dipertahankan (tidak dipakai oleh alur utama baru) agar state/fungsi tetap kompatibel --}}
    <div x-show="checkoutOpen" x-cloak class="hidden"></div>
</div>

<script>
function checkoutPage(orderCode = '', preferredUnitId = '', preferredTab = '') {
    return {
        ticketOnlyMode: preferredTab === 'tiket',
        preferredUnitId: Number.isSafeInteger(Number(preferredUnitId)) && Number(preferredUnitId) > 0 ? Number(preferredUnitId) : null,
        unitPrefillNotice: '',
        tab: preferredTab === 'tiket' ? 'tiket' : 'unit',
        todayStr: '',
        checkIn: '',
        checkOut: '',
        checkInTime: '14:00',
        checkOutTime: '12:00',
        unitType: 'all',
        availableUnits: [],
        selectedUnit: null,
        selectedPackageId: '',
        glampingPackages: [],
        aulaPackages: [],
        glampingRemainingSlots: null,
        aulaRemainingSlots: null,
        loadingUnits: false,
        unitsError: '',
        tickets: [],
        ticketQuantities: {},
        loadingTickets: false,
        addons: [],
        loadingAddons: false,
        cart: [],
        visitorName: '',
        visitorWhatsapp: '',
        visitorEmail: '',
        sending: false,
        errorMessage: '',
        success: null,
        lastTotal: 0,
        redirectTimer: null,
        detailOpen: false,
        detailProduct: null,
        detailKind: 'addon',
        detailImageIndex: 0,
        checkoutOpen: false,
        payModalOpen: false,

        // Merged payment state (dipadukan dari halaman /pembayaman)
        orderCode: orderCode,
        reservation: null,
        status: '',
        payment: null,
        gateway: { enabled: false, client_key: '', snap_js_url: '', methods: [] },
        manualInfo: {
            bank: @js($payment['bank'] ?? ''),
            account_number: @js($payment['account_number'] ?? ''),
            account_name: @js($payment['account_name'] ?? ''),
            whatsapp: @js($payment['whatsapp'] ?? ''),
        },
        payMode: 'manual',
        paying: false,
        payError: '',
        uploadError: '',
        filePreview: null,
        selectedFile: null,
        fileName: '',
        uploading: false,
        showPayment: false,
        loading: false,
        loadError: '',
        snapLoaded: false,
        copied: false,
        copiedAccount: false,

        unitTypeFilters: [
            { value: 'all', label: 'Semua' },
            { value: 'glamping', label: 'Glamping' },
            { value: 'aula', label: 'Aula' },
            { value: 'alat_wisata', label: 'Alat Wisata' },
        ],

        init() {
            this.refreshToday();
            if (this.orderCode) {
                this.showPayment = true;
                this.loadOrder();
                return;
            }
            if (this.ticketOnlyMode) {
                this.switchTab('tiket');
            } else {
                this.loadAddons();
                this.preloadPackages().then(() => {
                    if (this.preferredUnitId) this.preloadPreferredUnit();
                });
            }
        },

        async preloadPreferredUnit() {
            const preferredUnitId = this.preferredUnitId;
            this.preferredUnitId = null;

            try {
                const res = await fetch('/api/units', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat katalog unit.');

                const data = await res.json();
                const unit = Array.isArray(data.data)
                    ? data.data.find((candidate) => Number(candidate.id) === preferredUnitId)
                    : null;

                if (!unit) {
                    this.unitPrefillNotice = 'Unit pilihan dari beranda sudah tidak tersedia. Silakan pilih unit lain.';

                    return;
                }

                this.selectUnit(unit);
            } catch (error) {
                this.unitPrefillNotice = 'Unit pilihan belum dapat dimuat. Silakan pilih unit dari daftar.';
            }
        },

        async preloadPackages() {
            try {
                this.refreshToday();
                const d = this.todayStr;
                const res = await fetch(`/api/availability?check_in=${d}&check_out=${d}&check_in_time=08:00&check_out_time=09:00`);
                const data = await res.json();
                if (Array.isArray(data.glamping_packages)) this.glampingPackages = data.glamping_packages;
                if (Array.isArray(data.aula_packages)) this.aulaPackages = data.aula_packages;
            } catch (e) {}
        },

        refreshToday() {
            this.todayStr = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
        },

        ensureDatesValid() {
            this.refreshToday();
            if (this.tab === 'unit') {
                if (this.checkIn && this.checkIn < this.todayStr) this.checkIn = this.todayStr;
                if (this.isPackagedUnit() && this.selectedPackageId) {
                    const end = this.computePackageEnd();
                    if (end) { this.checkOut = end.date; this.checkOutTime = end.time; }
                } else {
                    if (!this.checkOut || this.checkOut < this.checkIn) this.checkOut = this.checkIn || '';
                    if (this.checkIn && this.checkOut) {
                        const inDT = this.dateTimeValue(this.checkIn, this.checkInTime);
                        let outDT = this.dateTimeValue(this.checkOut, this.checkOutTime);
                        if (outDT <= inDT) {
                            if (this.checkOut === this.checkIn) {
                                this.checkOutTime = this.addHourStr(this.checkInTime, 1);
                            } else {
                                this.checkOut = this.checkIn;
                                this.checkOutTime = this.addHourStr(this.checkInTime, 1);
                            }
                        }
                    }
                }
            } else {
                if (this.checkIn && this.checkIn < this.todayStr) this.checkIn = this.todayStr;
                this.checkOut = this.checkIn || '';
                this.checkInTime = '00:00';
                this.checkOutTime = '23:59';
            }
        },

        dateTimeValue(d, t) {
            return new Date(`${d}T${(t || '00:00')}:00`).getTime();
        },

        addHourStr(t, h) {
            const [hh, mm] = (t || '00:00').split(':').map(Number);
            const dt = new Date(2000, 0, 1, hh + h, mm || 0);
            const H = String(Math.min(dt.getHours(), 23)).padStart(2, '0');
            const M = String(dt.getMinutes()).padStart(2, '0');
            return `${H}:${M}`;
        },

        dateFromStr(str) {
            const [y, m, d] = str.split('-').map(Number);
            return new Date(y, m - 1, d);
        },

        strFromDate(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },

        addDaysStr(str, days) {
            const dt = this.dateFromStr(str);
            dt.setDate(dt.getDate() + days);
            return this.strFromDate(dt);
        },

        formatDateShort(str) {
            if (!str) return '';
            return this.dateFromStr(str).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
        },

        formatDateLong(str) {
            if (!str) return '';
            return this.dateFromStr(str).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        get minCheckout() {
            return this.checkIn || this.todayStr;
        },

        onCheckInChange() {
            this.ensureDatesValid();
            this.fetchAvailability();
        },

        setStayDates(inStr, outStr) {
            this.checkIn = inStr;
            this.checkOut = outStr;
            this.ensureDatesValid();
            this.fetchAvailability();
        },

        setStayToday() {
            this.setStayDates(this.todayStr, this.addDaysStr(this.todayStr, 1));
        },

        setStayTomorrow() {
            const inStr = this.addDaysStr(this.todayStr, 1);
            this.setStayDates(inStr, this.addDaysStr(inStr, 1));
        },

        setStayWeekend() {
            const base = this.dateFromStr(this.todayStr);
            const day = base.getDay();
            let daysToSat = (6 - day + 7) % 7;
            if (daysToSat === 0 && day === 6) daysToSat = 7;
            const sat = this.addDaysStr(this.todayStr, daysToSat);
            this.setStayDates(sat, this.addDaysStr(sat, 1));
        },

        onVisitDateChange() {
            this.ensureDatesValid();
        },

        setVisitOffset(days) {
            this.refreshToday();
            this.checkIn = this.addDaysStr(this.todayStr, days);
            this.ensureDatesValid();
        },

        setVisitWeekend() {
            const base = this.dateFromStr(this.todayStr);
            const day = base.getDay();
            let daysToSat = (6 - day + 7) % 7;
            if (daysToSat === 0 && day === 6) daysToSat = 7;
            this.setVisitOffset(daysToSat);
        },

        async switchTab(name) {
            this.tab = name;
            this.errorMessage = '';
            if (name === 'tiket') {
                this.checkInTime = '00:00';
                this.checkOutTime = '23:59';
                if (!this.checkIn) {
                    this.setVisitOffset(0);
                } else {
                    this.checkOut = this.checkIn;
                    this.ensureDatesValid();
                }
                if (this.tickets.length === 0) {
                    await this.loadTickets();
                }
            } else {
                if (this.checkInTime === '00:00') this.checkInTime = '14:00';
                if (this.checkOutTime === '23:59') this.checkOutTime = '12:00';
                this.ensureDatesValid();
            }
        },

        setUnitType(value) {
            this.unitType = value;
            if (value === 'glamping' || value === 'aula') {
                if (this.selectedUnit && this.selectedUnit.type !== value) this.selectedUnit = null;
                const pkgs = value === 'aula' ? this.aulaPackages : this.glampingPackages;
                if (!this.selectedPackageId || !pkgs.find(p => p.id === this.selectedPackageId)) {
                    this.selectedPackageId = pkgs[0]?.id || '';
                }
            } else if (value === 'alat_wisata') {
                this.selectedPackageId = '';
            }
            this.ensureDatesValid();
            this.fetchAvailability();
        },

        get filteredUnits() {
            if (this.unitType === 'all') return this.availableUnits;
            return this.availableUnits.filter(u => u.type === this.unitType);
        },

        isPackagedUnit() {
            return this.selectedUnit?.type === 'glamping' || this.selectedUnit?.type === 'aula';
        },

        currentPackages() {
            if (this.selectedUnit?.type === 'aula') return this.aulaPackages;
            if (this.selectedUnit?.type === 'glamping') return this.glampingPackages;
            if (this.unitType === 'aula') return this.aulaPackages;
            if (this.unitType === 'glamping') return this.glampingPackages;
            return [...(this.glampingPackages || []), ...(this.aulaPackages || [])];
        },

        get selectedPackage() {
            return this.currentPackages().find(p => p.id === this.selectedPackageId) || null;
        },

        computePackageEnd() {
            if (!this.checkIn || !this.checkInTime || !this.selectedPackage) return null;
            const start = new Date(`${this.checkIn}T${this.checkInTime}:00`);
            start.setHours(start.getHours() + Number(this.selectedPackage.duration_hours || 0));
            const y = start.getFullYear();
            const m = String(start.getMonth() + 1).padStart(2, '0');
            const d = String(start.getDate()).padStart(2, '0');
            const hh = String(start.getHours()).padStart(2, '0');
            const mm = String(start.getMinutes()).padStart(2, '0');
            return { date: `${y}-${m}-${d}`, time: `${hh}:${mm}` };
        },

        get nights() {
            if (this.isPackagedUnit() && this.selectedPackage) return 1;
            if (!this.checkIn || !this.checkOut) return 0;
            const diff = (new Date(this.checkOut) - new Date(this.checkIn)) / 86400000;
            return diff > 0 ? Math.ceil(diff) : 1;
        },

        get dateInvalid() {
            if (!this.checkIn || !this.checkInTime) return false;
            if (this.tab === 'unit' && this.isPackagedUnit() && this.selectedPackage) return false;
            if (!this.checkOut || !this.checkOutTime) return !!(this.checkIn && this.checkOut);
            return this.dateTimeValue(this.checkOut, this.checkOutTime) <= this.dateTimeValue(this.checkIn, this.checkInTime);
        },

        get unitSubtotal() {
            if (this.tab !== 'unit' || !this.selectedUnit) return 0;
            if (this.isPackagedUnit() && this.selectedPackage) return Number(this.selectedPackage.price);
            if (this.nights <= 0) return 0;
            return Number(this.selectedUnit.price) * this.nights;
        },

        get visibleCart() {
            return this.tab === 'tiket'
                ? this.cart.filter(item => item.category === 'tiket_masuk')
                : this.cart;
        },

        get cartSubtotal() {
            return this.visibleCart.reduce((sum, item) => sum + Number(item.price) * item.qty, 0);
        },

        get grandTotal() {
            return this.unitSubtotal + this.cartSubtotal;
        },

        get itemCount() {
            const unitCount = this.tab === 'unit' && this.selectedUnit ? 1 : 0;
            return unitCount + this.visibleCart.reduce((sum, item) => sum + item.qty, 0);
        },

        get detailImages() {
            return this.detailProduct?.images ?? [];
        },

        sanitizeWhatsapp() {
            const plus = this.visitorWhatsapp.trim().startsWith('+');
            let digits = this.visitorWhatsapp.replace(/\D/g, '');
            if (digits.length > 16) digits = digits.slice(0, 16);
            this.visitorWhatsapp = (plus ? '+' : '') + digits;
        },

        normalizeWhatsapp(raw) {
            let digits = String(raw ?? '').replace(/\D/g, '');
            if (!digits) return null;
            if (digits.startsWith('62')) {
            } else if (digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            } else if (digits.startsWith('8')) {
                digits = '62' + digits;
            }
            if (!digits.startsWith('628')) return null;
            if (digits.length < 10 || digits.length > 15) return null;
            return digits;
        },

        get whatsappValid() {
            return this.normalizeWhatsapp(this.visitorWhatsapp) !== null;
        },

        whatsappError() {
            const digits = this.visitorWhatsapp.replace(/\D/g, '');
            if (!digits) return 'Nomor WhatsApp wajib diisi (contoh: 081234567890).';
            if (!digits.startsWith('0') && !digits.startsWith('62') && !digits.startsWith('8')) {
                return 'Nomor WhatsApp harus diawali 08 atau 62 (contoh: 081234567890).';
            }
            return 'Nomor WhatsApp tidak valid. Gunakan 10–15 digit angka, diawali 08 atau 62 (contoh: 081234567890).';
        },

        get canOpenPayModal() {
            this.refreshToday();
            if (this.itemCount <= 0 || this.grandTotal <= 0) return false;
            if (this.tab === 'unit') {
                const packaged = this.isPackagedUnit();
                return !!this.selectedUnit && (!packaged || !!this.selectedPackageId) && !!this.checkIn && !!this.checkOut && !this.dateInvalid && this.checkIn >= this.todayStr;
            }
            return this.visibleCart.length > 0 && !!this.checkIn && this.checkIn >= this.todayStr;
        },

        openPayModal() {
            this.ensureDatesValid();
            if (!this.canOpenPayModal) return;
            this.errorMessage = '';
            this.payModalOpen = true;
        },

        closePayModal() {
            if (this.sending) return;
            this.payModalOpen = false;
        },

        // ------------------------------------------------------------------
        // Pembayaran (dipadukan dari halaman /pembayaman)
        // ------------------------------------------------------------------

        async loadOrder() {
            if (!this.orderCode) {
                this.showPayment = false;
                return;
            }
            this.loading = true;
            this.loadError = '';
            this.payError = '';
            this.uploadError = '';
            try {
                const res = await fetch('/api/reservations/' + encodeURIComponent(this.orderCode) + '/payment', { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.reservation = data.reservation;
                    this.payment = data.payment;
                    this.status = data.reservation?.status ?? this.payment?.status ?? '';
                    this.gateway = data.gateway || this.gateway;
                    if (data.manual) this.manualInfo = data.manual;
                    this.payMode = this.payment?.method === 'gateway' && this.gateway.enabled ? 'instant' : 'manual';
                    this.showPayment = true;
                } else {
                    this.loadError = data.message ?? 'Pesanan tidak ditemukan.';
                    this.showPayment = false;
                    this.errorMessage = this.loadError;
                }
            } catch (e) {
                this.loadError = 'Gagal terhubung ke server.';
                this.showPayment = false;
                this.errorMessage = this.loadError;
            } finally {
                this.loading = false;
            }
        },

        isPaid() {
            return ['paid', 'confirmed'].includes(this.status);
        },

        isWaitingManual() {
            return this.status === 'waiting_verification' && (this.payment?.method || 'manual_transfer') === 'manual_transfer';
        },

        statusLabel(status) {
            return {
                pending: 'Menunggu Pembayaran',
                waiting_verification: 'Menunggu Verifikasi',
                paid: 'Lunas',
                confirmed: 'Terverifikasi',
                cancelled: 'Dibatalkan',
                expired: 'Kedaluwarsa',
                failed: 'Gagal',
            }[status] ?? status;
        },

        statusBadge(status) {
            return {
                pending: 'bg-yellow-100 text-yellow-800',
                waiting_verification: 'bg-blue-100 text-blue-800',
                paid: 'bg-green-100 text-green-800',
                confirmed: 'bg-green-100 text-green-800',
                cancelled: 'bg-red-100 text-red-800',
            }[status] ?? 'bg-gray-100 text-gray-600';
        },

        formatWa(raw) {
            const digits = String(raw ?? '').replace(/\D/g, '');
            if (digits.startsWith('62')) return '0' + digits.slice(2);
            return String(raw ?? '');
        },

        async copyText(text) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (e) {
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                try { document.execCommand('copy'); return true; } catch (_) { return false; }
                finally { document.body.removeChild(el); }
            }
        },

        async copyCode() {
            this.copied = await this.copyText(this.reservation?.order_code ?? this.orderCode ?? '');
            setTimeout(() => { this.copied = false; }, 2000);
        },

        async copyAccount(number) {
            this.copiedAccount = await this.copyText(number);
            setTimeout(() => { this.copiedAccount = false; }, 2000);
        },

        setPayMode(mode) {
            this.payMode = mode;
            this.payError = '';
        },

        pickFile(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                this.uploadError = 'Ukuran file maksimal 2 MB.';
                return;
            }
            if (!file.type.startsWith('image/')) {
                this.uploadError = 'Hanya file gambar yang diizinkan.';
                return;
            }
            this.selectedFile = file;
            this.fileName = file.name;
            this.uploadError = '';
            const reader = new FileReader();
            reader.onload = (e) => { this.filePreview = e.target.result; };
            reader.readAsDataURL(file);
        },

        clearFile() {
            this.selectedFile = null;
            this.fileName = '';
            this.filePreview = null;
            this.uploadError = '';
        },

        async upload() {
            if (!this.selectedFile || !this.reservation) return;
            this.uploading = true;
            this.uploadError = '';

            const form = new FormData();
            form.append('order_code', this.reservation.order_code ?? this.orderCode);
            form.append('proof_image', this.selectedFile);

            try {
                const res = await fetch('/api/payments/upload', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: form,
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    await this.loadOrder();
                    this.clearFile();
                } else {
                    this.uploadError = data.message ?? 'Gagal mengirim bukti. Coba lagi.';
                }
            } catch (e) {
                this.uploadError = 'Koneksi gagal. Periksa jaringan Anda.';
            } finally {
                this.uploading = false;
            }
        },

        ensureSnap() {
            if (!this.gateway.enabled || !this.gateway.client_key) return false;
            if (window.snap && this.snapLoaded) return true;
            if (document.getElementById('midtrans-snap')) { this.snapLoaded = !!window.snap; return this.snapLoaded; }
            const s = document.createElement('script');
            s.id = 'midtrans-snap';
            s.src = this.gateway.snap_js_url || 'https://app.sandbox.midtrans.com/snap/snap.js';
            s.setAttribute('data-client-key', this.gateway.client_key);
            s.onload = () => { this.snapLoaded = true; };
            document.head.appendChild(s);
            this.snapLoaded = !!window.snap;
            return true;
        },

        async payInstant() {
            if (!this.gateway.enabled) { this.payError = 'Pembayaran otomatis belum dikonfigurasi. Gunakan transfer manual.'; return; }
            this.paying = true; this.payError = '';
            try {
                const res = await fetch('/api/payments/midtrans/create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ order_code: this.reservation?.order_code || this.orderCode }),
                });
                const data = await res.json();
                if (!res.ok || !data.success || !data.snap_token) {
                    this.payError = data.message || 'Gagal memulai pembayaran otomatis.';
                    return;
                }
                this.ensureSnap();
                const open = () => window.snap.pay(data.snap_token, {
                    onSuccess: () => this.loadOrder(),
                    onPending: () => this.loadOrder(),
                    onError: () => { this.payError = 'Pembayaran gagal. Silakan coba lagi.'; },
                    onClose: () => this.loadOrder(),
                });
                if (window.snap) open(); else setTimeout(open, 800);
            } catch (e) {
                this.payError = 'Koneksi gagal. Coba lagi.';
            } finally { this.paying = false; }
        },

        get canSubmit() {
            if (this.tab === 'unit' && this.selectedUnit && (this.selectedUnit.type === 'glamping' || this.selectedUnit.type === 'aula') && this.checkIn) {
                this.ensureDatesValid();
            }
            if (this.sending || !this.visitorName.trim() || !this.whatsappValid) return false;
            if (this.tab === 'unit') {
                const packaged = this.isPackagedUnit();
                return !!this.selectedUnit && (!packaged || !!this.selectedPackageId) && this.unitSubtotal > 0 && !!this.checkIn && !!this.checkOut && !this.dateInvalid && this.checkIn >= this.todayStr;
            }
            return this.cart.length > 0 && !!this.checkIn && this.checkIn >= this.todayStr;
        },

        typeEmoji(type) {
            return { glamping: '🏕️', aula: '🏛️', alat_wisata: '🥾' }[type] ?? '📦';
        },

        typeLabel(type) {
            return { glamping: 'Glamping', aula: 'Aula', alat_wisata: 'Alat Wisata' }[type] ?? type;
        },

        categoryEmoji(category) {
            return {
                tiket_masuk: '🎫', makanan: '🍜', minuman: '🥤',
                souvenir: '🎁', baju_merchandise: '👕', produk_umkm: '☕',
            }[category] ?? '🛍️';
        },

        formatIDR(value) {
            return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        },

        async fetchAvailability() {
            this.ensureDatesValid();
            if (!this.checkIn) return;
            if (this.checkIn < this.todayStr) return;
            const packaged = (this.isPackagedUnit() || this.unitType === 'glamping' || this.unitType === 'aula') && this.selectedPackageId;
            if (!packaged && (!this.checkOut || this.dateInvalid)) return;

            const prevSelected = this.selectedUnit ? { ...this.selectedUnit } : null;
            this.loadingUnits = true;
            this.unitsError = '';
            try {
                const params = new URLSearchParams({
                    check_in: this.checkIn,
                    check_in_time: this.checkInTime || (packaged ? '08:00' : '14:00'),
                });
                if (packaged) {
                    params.set('package_id', this.selectedPackageId);
                    const t = this.selectedUnit?.type || (this.unitType === 'aula' ? 'aula' : (this.unitType === 'glamping' ? 'glamping' : null));
                    if (t) params.set('type', t);
                } else {
                    params.set('check_out', this.checkOut);
                    params.set('check_out_time', this.checkOutTime || '12:00');
                }
                const res = await fetch(`/api/availability?${params.toString()}`);
                const data = await res.json();
                if (!res.ok) {
                    this.unitsError = data.message || 'Gagal memuat ketersediaan.';
                    this.availableUnits = [];
                    this.glampingRemainingSlots = null;
                    this.aulaRemainingSlots = null;
                    if (!(prevSelected && (prevSelected.type === 'glamping' || prevSelected.type === 'aula'))) {
                        this.selectedUnit = null;
                    }
                    return;
                }
                this.availableUnits = data.data || [];
                if (Array.isArray(data.glamping_packages)) this.glampingPackages = data.glamping_packages;
                if (Array.isArray(data.aula_packages)) this.aulaPackages = data.aula_packages;
                if (!Array.isArray(data.glamping_packages) && Array.isArray(data.packages)) this.glampingPackages = data.packages;
                this.glampingRemainingSlots = (data.glamping_remaining_slots ?? null);
                this.aulaRemainingSlots = (data.aula_remaining_slots ?? null);

                if (prevSelected) {
                    const found = this.availableUnits.find(u => u.id === prevSelected.id);
                    if (found) {
                        this.selectedUnit = found;
                    } else if ((prevSelected.type === 'glamping' || prevSelected.type === 'aula') && this.selectedPackageId) {
                        const slots = prevSelected.type === 'glamping' ? this.glampingRemainingSlots : this.aulaRemainingSlots;
                        this.selectedUnit = (slots === null || slots > 0) ? prevSelected : null;
                    } else {
                        this.selectedUnit = null;
                    }
                } else {
                    this.selectedUnit = null;
                }

                if (this.selectedUnit && (this.selectedUnit.type === 'glamping' || this.selectedUnit.type === 'aula')) {
                    const pkgs = this.selectedUnit.type === 'aula' ? this.aulaPackages : this.glampingPackages;
                    if (!this.selectedPackageId || !pkgs.find(p => p.id === this.selectedPackageId)) {
                        this.selectedPackageId = pkgs[0]?.id || '';
                    }
                }
            } catch (e) {
                this.unitsError = 'Gagal memuat ketersediaan. Periksa koneksi Anda.';
                if (!(prevSelected && (prevSelected.type === 'glamping' || prevSelected.type === 'aula') && this.selectedPackageId)) {
                    this.selectedUnit = null;
                }
            } finally {
                this.loadingUnits = false;
            }
        },

        selectUnit(unit) {
            this.selectedUnit = unit;
            this.errorMessage = '';
            this.unitPrefillNotice = '';
            if (unit.type === 'glamping' || unit.type === 'aula') {
                const pkgs = unit.type === 'aula' ? this.aulaPackages : this.glampingPackages;
                if (!this.selectedPackageId || !pkgs.find(p => p.id === this.selectedPackageId)) {
                    this.selectedPackageId = pkgs[0]?.id || '';
                }
                if (!this.checkIn) this.checkIn = this.todayStr;
                this.checkInTime = '08:00';
            } else {
                this.selectedPackageId = '';
                if (!this.checkIn) this.checkIn = this.todayStr;
                if (!this.checkInTime) this.checkInTime = '14:00';
            }
            this.ensureDatesValid();
            if (this.checkIn) this.fetchAvailability();
        },

        onPackageChange() {
            this.errorMessage = '';
            if (this.selectedUnit && !this.isPackagedUnit()) this.selectedUnit = null;
            if ((this.selectedUnit?.type === 'glamping' || this.selectedUnit?.type === 'aula' || this.unitType === 'glamping' || this.unitType === 'aula') && this.selectedPackageId) {
                if (!this.checkIn) this.checkIn = this.todayStr;
                this.checkInTime = '08:00';
            }
            this.ensureDatesValid();
            if (this.checkIn) this.fetchAvailability();
        },

        async loadTickets() {
            this.loadingTickets = true;
            try {
                const res = await fetch('/api/products?category=tiket_masuk&type=addon');
                const data = await res.json();
                const availableTickets = data.data || [];
                const entranceTicket = availableTickets.find(ticket => ticket.name?.trim().toLowerCase() === 'tiket masuk')
                    ?? availableTickets[0];
                this.tickets = entranceTicket ? [entranceTicket] : [];
                this.tickets.forEach(t => { this.ticketQuantities[t.id] = 1; });
            } catch (e) {
                this.errorMessage = 'Gagal memuat Tiket Masuk.';
            } finally {
                this.loadingTickets = false;
            }
        },

        async loadAddons() {
            this.loadingAddons = true;
            try {
                const res = await fetch('/api/products?type=addon');
                const data = await res.json();
                this.addons = (data.data || []).filter(p => p.category !== 'tiket_masuk');
            } catch (e) {
            } finally {
                this.loadingAddons = false;
            }
        },

        ticketQty(id) {
            return this.ticketQuantities[id] ?? 1;
        },

        incTicketQty(ticket) {
            const current = this.ticketQty(ticket.id);
            if (current < (ticket.stock || 1)) this.ticketQuantities[ticket.id] = current + 1;
        },

        decTicketQty(ticket) {
            const current = this.ticketQty(ticket.id);
            if (current > 1) this.ticketQuantities[ticket.id] = current - 1;
        },

        addTicket(ticket) {
            const existing = this.cart.find(i => i.id === ticket.id);
            if (!existing) {
                this.cart.push({ id: ticket.id, name: ticket.name, price: Number(ticket.price), qty: 1, category: 'tiket_masuk' });
            }
            this.errorMessage = '';
        },

        addToCart(product) {
            const existing = this.cart.find(i => i.id === product.id);
            if (existing) {
                if (existing.qty < product.stock) existing.qty += 1;
            } else {
                this.cart.push({ id: product.id, name: product.name, price: Number(product.price), qty: 1, category: product.category });
            }
            this.errorMessage = '';
        },

        openDetail(product, kind = 'addon') {
            this.detailProduct = product;
            this.detailKind = kind;
            this.detailImageIndex = 0;
            this.detailOpen = true;
        },

        closeDetail() {
            this.detailOpen = false;
        },

        prevDetailImage() {
            const n = this.detailImages.length;
            if (!n) return;
            this.detailImageIndex = (this.detailImageIndex - 1 + n) % n;
        },

        nextDetailImage() {
            const n = this.detailImages.length;
            if (!n) return;
            this.detailImageIndex = (this.detailImageIndex + 1) % n;
        },

        detailAdd() {
            if (!this.detailProduct || (this.detailProduct.stock ?? 0) <= 0) return;
            if (this.detailKind === 'tiket') this.addTicket(this.detailProduct);
            else this.addToCart(this.detailProduct);
            this.closeDetail();
        },

        openCheckout() {
            if (this.itemCount === 0) return;
            this.errorMessage = '';
            this.checkoutOpen = true;
        },

        closeCheckout() {
            this.checkoutOpen = false;
        },

        categoryLabel(category) {
            return {
                tiket_masuk: 'Tiket Masuk', makanan: 'Makanan', minuman: 'Minuman',
                souvenir: 'Souvenir', baju_merchandise: 'Baju & Merchandise', produk_umkm: 'Produk UMKM',
            }[category] ?? 'Produk';
        },

        incCart(item) {
            if (item.category === 'tiket_masuk') return;
            const max = item.category === 'tiket_masuk'
                ? this.tickets.find(t => t.id === item.id)?.stock ?? 99
                : this.addons.find(a => a.id === item.id)?.stock ?? 99;
            if (item.qty < max) item.qty += 1;
        },

        decCart(item) {
            if (item.category === 'tiket_masuk') return;
            if (item.qty > 1) item.qty -= 1;
        },

        removeCart(item) {
            this.cart = this.cart.filter(i => i.id !== item.id);
        },

        cancelAutoRedirect() {
            if (this.redirectTimer) {
                clearTimeout(this.redirectTimer);
                this.redirectTimer = null;
            }
        },

        resetAll() {
            this.cancelAutoRedirect();
            this.tab = 'unit';
            this.checkIn = '';
            this.checkOut = '';
            this.checkInTime = '14:00';
            this.checkOutTime = '12:00';
            this.unitType = 'all';
            this.availableUnits = [];
            this.selectedUnit = null;
            this.selectedPackageId = '';
            this.tickets = [];
            this.ticketQuantities = {};
            this.cart = [];
            this.visitorName = '';
            this.visitorWhatsapp = '';
            this.detailOpen = false;
            this.detailProduct = null;
            this.detailImageIndex = 0;
            this.checkoutOpen = false;
            this.payModalOpen = false;
            this.visitorEmail = '';
            this.errorMessage = '';
            this.success = null;
            this.orderCode = '';
            this.reservation = null;
            this.status = '';
            this.payment = null;
            this.payMode = 'manual';
            this.showPayment = false;
            this.copied = false;
            this.copiedAccount = false;
            this.filePreview = null;
            this.selectedFile = null;
            this.fileName = '';
            this.uploadError = '';
            this.payError = '';
            this.loading = false;
            this.loadError = '';
        },

        async submit() {
            this.ensureDatesValid();
            if (!this.canSubmit) return;
            this.sending = true;
            this.errorMessage = '';
            this.lastTotal = this.grandTotal;

            const unitCheckOut = this.tab === 'unit' ? this.checkOut : null;
            const payload = {
                visitor_name: this.visitorName,
                visitor_whatsapp: this.normalizeWhatsapp(this.visitorWhatsapp) ?? this.visitorWhatsapp,
                visitor_email: this.visitorEmail || null,
                unit_id: this.tab === 'unit' ? this.selectedUnit?.id ?? null : null,
                package_id: (this.tab === 'unit' && this.isPackagedUnit()) ? (this.selectedPackageId || null) : null,
                check_in_date: this.checkIn,
                check_in_time: this.checkInTime,
                check_out_date: unitCheckOut,
                check_out_time: this.checkOutTime,
                addons: this.visibleCart.map(item => ({ product_id: item.id, quantity: item.qty })),
                total_price: this.grandTotal,
            };

            try {
                const res = await fetch('/api/reservations', {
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
                    this.cancelAutoRedirect();
                    this.closePayModal();
                    this.orderCode = data.order_code;
                    this.success = null;
                    this.clearFile();
                    await this.loadOrder();
                    if (!this.showPayment) {
                        this.errorMessage = this.loadError || 'Gagal memuat halaman pembayaran.';
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    this.errorMessage = data.errors?.visitor_whatsapp?.[0]
                        || (data.errors ? Object.values(data.errors).flat()[0] : null)
                        || data.message
                        || 'Gagal membuat pesanan. Coba lagi.';
                }
            } catch (e) {
                this.errorMessage = 'Koneksi gagal. Periksa jaringan Anda.';
            } finally {
                this.sending = false;
            }
        },
    };
}
</script>
@endsection
