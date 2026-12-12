@extends('layouts.app')

@section('title', 'Booking — SIRESTEDUH')

@section('content')
@php($ticketTabActive = request('tab') === 'tiket' && ! request()->filled('unit_id'))
<div class="mx-auto max-w-4xl px-4 py-8">
    
    {{-- Header --}}
    <header class="mb-8 text-center">
        <h1 class="font-display text-3xl font-semibold text-emerald-950 sm:text-4xl">Booking &amp; Tiket</h1>
        <p class="mx-auto mt-2 max-w-xl text-sm text-gray-600 sm:text-base">Pilih unit atau tiket, isi data, dan konfirmasi — e-ticket QR otomatis dikirim ke WhatsApp setelah pembayaran diverifikasi.</p>
    </header>

    {{-- Step Indicator (untuk unit booking) --}}
    <div id="step-indicator" class="mb-6 hidden">
        <div class="flex items-center justify-center gap-2">
            <div id="step-1-indicator" class="flex items-center gap-2">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">1</div>
                <span id="step-1-label" class="hidden text-sm font-medium text-gray-700 sm:inline">Pilih Unit</span>
            </div>
            <div class="h-px w-4 bg-gray-300 sm:w-8"></div>
            <div id="step-2-indicator" class="flex items-center gap-2 opacity-50">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-300 text-sm font-bold text-white">2</div>
                <span id="step-2-label" class="hidden text-sm font-medium text-gray-700 sm:inline">Jadwal</span>
            </div>
            <div class="h-px w-4 bg-gray-300 sm:w-8"></div>
            <div id="step-3-indicator" class="flex items-center gap-2 opacity-50">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-300 text-sm font-bold text-white">3</div>
                <span id="step-3-label" class="hidden text-sm font-medium text-gray-700 sm:inline">Data</span>
            </div>
        </div>
    </div>

    {{-- Tab Switcher — tiket disembunyikan saat masuk dari sewa (unit_id) --}}
    <div id="tab-switcher" class="mb-6 flex gap-1 rounded-xl bg-gray-100 p-1 sm:gap-2">
        <button 
            type="button"
            id="tab-unit"
            class="flex-1 rounded-lg px-3 py-2 text-xs font-semibold transition sm:px-4 sm:py-2.5 sm:text-sm {{ $ticketTabActive ? 'text-gray-600 hover:text-emerald-950' : 'bg-white text-emerald-700 shadow-sm' }}"
        >
            <x-icon name="tent" class="w-4 h-4 inline-block align-[-3px] mr-0.5" /> Unit
        </button>
        @unless(request()->filled('unit_id'))
        <button 
            type="button"
            id="tab-tiket"
            class="flex-1 rounded-lg px-3 py-2 text-xs font-semibold transition sm:px-4 sm:py-2.5 sm:text-sm {{ $ticketTabActive ? 'bg-white text-emerald-700 shadow-sm' : 'text-gray-600 hover:text-emerald-950' }}"
        >
            <x-icon name="ticket" class="w-4 h-4 inline-block align-[-3px] mr-0.5" /> Tiket
        </button>
        @endunless
    </div>

    {{-- UNIT BOOKING FORM --}}
    <div id="unit-form" class="{{ $ticketTabActive ? 'hidden' : '' }}">
        <form id="booking-form" class="space-y-6">
            
            {{-- ========== STEP 1 (HP): pilih unit + jadwal ========== --}}
            <div id="unit-step-1" class="space-y-6 lg:block">
            {{-- Pilih Unit --}}
            <div class="rounded-xl border border-emerald-100 bg-white p-5">
                <h2 class="mb-4 font-display text-lg font-semibold text-emerald-950">1. Pilih Unit</h2>
                
                <div id="unit-grid" class="grid gap-4 sm:grid-cols-2">
                    <div class="col-span-full flex items-center justify-center py-8">
                        <div class="text-center">
                            <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></div>
                            <p class="mt-3 text-sm text-gray-600">Memuat unit...</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Jadwal (conditional based on unit type) --}}
            <div id="schedule-section" class="rounded-xl border border-emerald-100 bg-white p-5 hidden">
                <h2 class="mb-4 font-display text-lg font-semibold text-emerald-950">2. Jadwal</h2>
                
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="check-in-date" class="mb-1 block text-sm font-medium text-gray-700">
                            Tanggal check-in <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="date" 
                            id="check-in-date" 
                            required
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                        >
                    </div>

                    <div id="check-out-date-container">
                        <label for="check-out-date" class="mb-1 block text-sm font-medium text-gray-700">
                            Tanggal check-out <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="date" 
                            id="check-out-date"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                        >
                    </div>
                </div>

                {{-- Package selection for glamping/aula --}}
                <div id="package-section" class="mt-4 hidden">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Pilih paket <span class="text-red-500">*</span>
                    </label>
                    <select 
                        id="package-select"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    >
                        <option value="">-- Pilih paket --</option>
                    </select>
                    <div id="package-info" class="mt-2 hidden rounded-lg bg-emerald-50 border border-emerald-200 p-3">
                        <p class="text-sm text-emerald-800">
                            <span class="font-medium">Durasi:</span> <span id="package-duration">-</span> jam
                            <br>
                            <span class="text-xs text-emerald-600">Mulai saat check-in/scan tiket</span>
                        </p>
                    </div>
                </div>
            </div>

            {{-- Lanjut ke data pemesan (khusus HP; desktop tetap tampil semua) --}}
            <button type="button" id="unit-next-btn"
                    class="hidden w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-base font-semibold text-white transition hover:bg-emerald-700 active:scale-95 lg:hidden">
                Lanjut isi data &rarr;
            </button>
            </div>

            {{-- ========== STEP 2 (HP): data pemesan ========== --}}
            <div id="unit-step-2" class="space-y-6 hidden lg:block">
            {{-- Data Pemesan --}}
            <div id="data-section" class="rounded-xl border border-emerald-100 bg-white p-5 hidden">
                <h2 class="mb-4 font-display text-lg font-semibold text-emerald-950">3. Data Pemesan</h2>
                
                <div class="space-y-4">
                    <div>
                        <label for="nama" class="mb-1 block text-sm font-medium text-gray-700">
                            Nama lengkap <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="nama" 
                            required
                            autocomplete="name"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            placeholder="Contoh: Budi Santoso"
                        >
                    </div>

                    <div>
                        <label for="whatsapp" class="mb-1 block text-sm font-medium text-gray-700">
                            Nomor WhatsApp <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="tel" 
                            id="whatsapp" 
                            required
                            autocomplete="tel"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            placeholder="081234567890"
                            pattern="08[0-9]{8,11}"
                        >
                        <p class="mt-1 text-xs text-gray-500">Untuk konfirmasi & e-ticket</p>
                    </div>

                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium text-gray-700">
                            Email <span class="text-gray-400">(opsional)</span>
                        </label>
                        <input 
                            type="email" 
                            id="email"
                            autocomplete="email"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            placeholder="nama@email.com"
                        >
                    </div>

                    {{-- Family Booking (hanya untuk glamping) --}}
                    <div id="family-booking-section" class="hidden rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex items-start gap-3">
                            <input 
                                type="checkbox" 
                                id="is-family-booking"
                                class="mt-1 h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-2 focus:ring-emerald-500/20"
                            >
                            <div class="flex-1">
                                <label for="is-family-booking" class="font-medium text-amber-900">
                                    Penyewaan untuk keluarga (berkeluarga)
                                </label>
                                <p class="mt-1 text-xs text-amber-700">
                                    Wajib mengisi data KTP & surat nikah untuk penyewaan glamping keluarga
                                </p>
                            </div>
                        </div>

                        {{-- Family booking details (shown when checkbox is checked) --}}
                        <div id="family-booking-details" class="mt-4 hidden space-y-4 border-t border-amber-200 pt-4">
                            <div class="rounded-lg bg-white p-4">
                                <h4 class="mb-3 font-semibold text-emerald-950">Data KTP (Suami)</h4>
                                <div class="space-y-3">
                                    <div>
                                        <label for="ktp-number" class="mb-1 block text-sm font-medium text-gray-700">
                                            Nomor KTP <span class="text-red-500">*</span>
                                        </label>
                                        <input 
                                            type="text" 
                                            id="ktp-number"
                                            maxlength="16"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            placeholder="16 digit nomor KTP"
                                            pattern="[0-9]{16}"
                                        >
                                        <p id="ktp-number-error" class="mt-1 hidden text-xs text-red-600">Nomor KTP harus 16 digit angka</p>
                                    </div>
                                    <div>
                                        <label for="ktp-name" class="mb-1 block text-sm font-medium text-gray-700">
                                            Nama sesuai KTP <span class="text-red-500">*</span>
                                        </label>
                                        <input 
                                            type="text" 
                                            id="ktp-name"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            placeholder="Nama lengkap sesuai KTP"
                                        >
                                        <p id="ktp-name-error" class="mt-1 hidden text-xs text-red-600">Nama sesuai KTP wajib diisi</p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-lg bg-white p-4">
                                <h4 class="mb-3 font-semibold text-emerald-950">Data Surat Nikah</h4>
                                <div class="space-y-3">
                                    <div>
                                        <label for="marriage-cert-number" class="mb-1 block text-sm font-medium text-gray-700">
                                            Nomor Surat Nikah <span class="text-red-500">*</span>
                                        </label>
                                        <input 
                                            type="text" 
                                            id="marriage-cert-number"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                            placeholder="Nomor surat nikah"
                                        >
                                        <p id="marriage-cert-error" class="mt-1 hidden text-xs text-red-600">Nomor surat nikah wajib diisi</p>
                                    </div>
                                    <div>
                                        <label for="marriage-date" class="mb-1 block text-sm font-medium text-gray-700">
                                            Tanggal Nikah <span class="text-red-500">*</span>
                                        </label>
                                        <input 
                                            type="date" 
                                            id="marriage-date"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                        >
                                        <p id="marriage-date-error" class="mt-1 hidden text-xs text-red-600">Tanggal nikah wajib diisi</p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-lg bg-blue-50 border border-blue-200 p-3">
                                <p class="text-xs text-blue-800">
                                    <span class="font-medium"><x-icon name="document" class="w-3.5 h-3.5 inline-block align-[-2px] mr-0.5" />Penting:</span> 
                                    Data ini wajib diisi untuk penyewaan glamping keluarga. 
                                    Pastikan data sesuai dengan dokumen asli.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kode Voucher — tampil di langkah data pemesan HANYA bila ada promo aktif --}}
            @if($promoVoucher)
            <div class="rounded-xl border border-violet-100 bg-violet-50/60 p-4">
                <label for="unit-voucher" class="mb-1 block text-sm font-medium text-gray-700">
                    🎟️ Kode Voucher <span class="text-xs font-normal text-gray-400">(opsional — diskon dihitung otomatis)</span>
                </label>
                <p class="mb-2 text-xs text-violet-700">
                    Promo aktif: <span class="font-mono font-bold">{{ $promoVoucher->code }}</span> &mdash; {{ $promoVoucher->summaryLabel() }}
                </p>
                <input type="text" id="unit-voucher" maxlength="20" placeholder="mis. {{ $promoVoucher->code }}"
                       class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 font-mono text-sm uppercase tracking-wide text-emerald-950 placeholder:normal-case placeholder:tracking-normal focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20">
            </div>
            @endif

            {{-- Submit --}}
            <button 
                type="submit"
                id="submit-btn"
                disabled
                class="w-full rounded-lg bg-emerald-600 px-6 py-3.5 text-base font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300"
            >
                Konfirmasi Booking
            </button>
            </div>
        </form>
    </div>

    {{-- TIKET BOOKING FORM --}}
    <div id="tiket-form" class="{{ $ticketTabActive ? '' : 'hidden' }}">
        <form id="ticket-form" class="space-y-6">
            
            {{-- ========== STEP 1 (HP): pilih tiket ========== --}}
            <div id="tiket-step-1" class="space-y-6 lg:block">
            {{-- Pilih Tiket --}}
            <div class="rounded-xl border border-emerald-100 bg-white p-5">
                <h2 class="mb-4 font-display text-lg font-semibold text-emerald-950">Pilih Tiket</h2>
                
                <div id="tiket-grid" class="grid gap-4 sm:grid-cols-2">
                    <div class="col-span-full flex items-center justify-center py-8">
                        <div class="text-center">
                            <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></div>
                            <p class="mt-3 text-sm text-gray-600">Memuat tiket...</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lanjut ke data pembeli (khusus HP) --}}
            <button type="button" id="tiket-next-btn"
                    class="hidden w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-base font-semibold text-white transition hover:bg-emerald-700 active:scale-95 lg:hidden">
                Lanjut isi data &rarr;
            </button>
            </div>

            {{-- ========== STEP 2 (HP): data pembeli & ringkasan ========== --}}
            <div id="tiket-step-2" class="space-y-6 hidden lg:block">
            {{-- Data Cepat --}}
            <div class="rounded-xl border border-emerald-100 bg-white p-5">
                <h2 class="mb-4 font-display text-lg font-semibold text-emerald-950">Data & Tanggal</h2>
                
                <div class="space-y-4">
                    <div>
                        <label for="tiket-date" class="mb-1 block text-sm font-medium text-gray-700">
                            Tanggal kunjungan <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="date" 
                            id="tiket-date"
                            required
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                        >
                    </div>

                    <div>
                        <label for="tiket-nama" class="mb-1 block text-sm font-medium text-gray-700">
                            Nama lengkap <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="tiket-nama" 
                            required
                            autocomplete="name"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            placeholder="Nama sesuai KTP"
                        >
                    </div>

                    <div>
                        <label for="tiket-whatsapp" class="mb-1 block text-sm font-medium text-gray-700">
                            Nomor WhatsApp <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="tel" 
                            id="tiket-whatsapp" 
                            required
                            autocomplete="tel"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-emerald-950 placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            placeholder="081234567890"
                            pattern="08[0-9]{8,11}"
                        >
                        <p class="mt-1 text-xs text-gray-500">E-ticket akan dikirim ke nomor ini</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Jumlah tiket
                        </label>
                        <div class="flex items-center gap-3">
                            <button 
                                type="button"
                                id="qty-minus"
                                class="flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition hover:bg-emerald-50/60"
                            >
                                −
                            </button>
                            <span id="qty-display" class="min-w-[3rem] text-center text-xl font-bold text-emerald-950">1</span>
                            <button 
                                type="button"
                                id="qty-plus"
                                class="flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition hover:bg-emerald-50/60"
                            >
                                +
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Info Harga --}}
            <div id="tiket-summary" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-emerald-800">Total:</span>
                    <span id="tiket-total" class="text-xl font-bold text-emerald-700">Rp 0</span>
                </div>
            </div>

            {{-- Kode Voucher — tampil di langkah data pembeli HANYA bila ada promo aktif --}}
            @if($promoVoucher)
            <div class="rounded-xl border border-violet-100 bg-violet-50/60 p-4">
                <label for="tiket-voucher" class="mb-1 block text-sm font-medium text-gray-700">
                    🎟️ Kode Voucher <span class="text-xs font-normal text-gray-400">(opsional — diskon dihitung otomatis)</span>
                </label>
                <p class="mb-2 text-xs text-violet-700">
                    Promo aktif: <span class="font-mono font-bold">{{ $promoVoucher->code }}</span> &mdash; {{ $promoVoucher->summaryLabel() }}
                </p>
                <input type="text" id="tiket-voucher" maxlength="20" placeholder="mis. {{ $promoVoucher->code }}"
                       class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 font-mono text-sm uppercase tracking-wide text-emerald-950 placeholder:normal-case placeholder:tracking-normal focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20">
            </div>
            @endif

            {{-- Submit --}}
            <button 
                type="submit"
                id="tiket-submit-btn"
                disabled
                class="w-full rounded-lg bg-emerald-600 px-6 py-4 text-base font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300"
            >
                Bayar Sekarang
            </button>

            <p class="text-center text-xs text-gray-500">
                E-ticket langsung dikirim setelah pembayaran terverifikasi
            </p>
            </div>
        </form>
    </div>

    {{-- ================= PAYMENT SECTION (In-Page) ================= --}}
    <div id="payment-section" class="hidden">
        <div class="mx-auto max-w-3xl">
            {{-- Header --}}
            <div class="mb-6 text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100">
                    <svg class="h-8 w-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h2 class="mb-2 text-2xl font-bold text-emerald-950">Booking Berhasil!</h2>
                <p class="text-gray-600">Silakan lakukan pembayaran untuk konfirmasi booking Anda</p>
            </div>

            {{-- Ringkasan ringkas — total jadi fokus --}}
            <div class="mb-6 rounded-xl border border-emerald-100 bg-white p-6 text-center shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Total Pembayaran</p>
                <p id="payment-total" class="mt-1 text-3xl font-bold text-emerald-700">Rp 0</p>
                <p id="payment-discount" class="hidden mt-2 rounded-lg bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700 ring-1 ring-violet-200"></p>
                <p class="mt-3 font-mono text-xs text-gray-500">Kode booking: <span id="payment-order-code" class="font-bold text-emerald-950">SIRES-XXXX</span></p>
            </div>

            {{-- Pilih metode --}}
            <p class="mb-2 text-sm font-bold text-emerald-950">Metode Pembayaran</p>
            <div id="payment-method-switch" class="mb-6 grid gap-1 rounded-xl bg-gray-100 p-1 {{ config('services.midtrans.enabled') ? 'grid-cols-2' : 'grid-cols-1' }}">
                @if(config('services.midtrans.enabled'))
                <button type="button" id="pay-method-midtrans" aria-pressed="true"
                        class="rounded-lg bg-white px-3 py-2.5 text-sm font-bold text-purple-700 shadow-sm transition">Bayar Otomatis</button>
                @endif
                <button type="button" id="pay-method-manual" aria-pressed="{{ config('services.midtrans.enabled') ? 'false' : 'true' }}"
                        class="rounded-lg px-3 py-2.5 text-sm font-bold text-gray-600 transition">Transfer Manual</button>
            </div>

            {{-- Payment Methods --}}
            <div class="mb-6">
                <div id="panel-midtrans">
                {{-- Midtrans (Instant Payment) --}}
                @if(config('services.midtrans.enabled'))
                <div class="mb-4 rounded-xl border-2 border-purple-300 bg-gradient-to-br from-purple-50 to-blue-50 p-6 shadow-md">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-purple-600 text-white shadow-lg">
                            <x-icon name="credit-card" class="w-6 h-6" />
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-purple-900">Bayar Instant dengan Midtrans</h4>
                            <p class="text-sm text-purple-700">VA, E-Wallet, QRIS — Auto verify & instant!</p>
                        </div>
                        <span class="rounded-full bg-green-500 px-3 py-1 text-xs font-bold text-white">RECOMMENDED</span>
                    </div>
                    
                    <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div class="rounded-lg bg-white/80 p-2 text-center">
                            <div class="flex justify-center"><x-icon name="bank" class="w-6 h-6 text-purple-600" /></div>
                            <p class="mt-1 text-xs font-semibold text-gray-700">Virtual Account</p>
                            <p class="text-[10px] text-gray-500">BCA, BNI, BRI, Permata</p>
                        </div>
                        <div class="rounded-lg bg-white/80 p-2 text-center">
                            <div class="flex justify-center"><x-icon name="device-phone" class="w-6 h-6 text-blue-600" /></div>
                            <p class="mt-1 text-xs font-semibold text-gray-700">E-Wallet</p>
                            <p class="text-[10px] text-gray-500">GoPay, ShopeePay</p>
                        </div>
                        <div class="rounded-lg bg-white/80 p-2 text-center">
                            <div class="flex justify-center"><x-icon name="qr-code" class="w-6 h-6 text-gray-700" /></div>
                            <p class="mt-1 text-xs font-semibold text-gray-700">QRIS</p>
                            <p class="text-[10px] text-gray-500">Scan QR code</p>
                        </div>
                        <div class="rounded-lg bg-white/80 p-2 text-center">
                            <div class="flex justify-center"><x-icon name="activity" class="w-6 h-6 text-amber-500" /></div>
                            <p class="mt-1 text-xs font-semibold text-gray-700">Instant</p>
                            <p class="text-[10px] text-gray-500">Auto verify</p>
                        </div>
                    </div>
                    
                    <button type="button" 
                            id="midtrans-pay-btn"
                            class="w-full rounded-xl bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-4 text-base font-bold text-white shadow-lg transition-all duration-200 hover:from-purple-700 hover:to-blue-700 hover:shadow-xl active:scale-95 disabled:cursor-not-allowed disabled:opacity-50">
                        <x-icon name="credit-card" class="w-5 h-5 inline-block align-[-4px] mr-1" /> Bayar Sekarang (Instant & Auto Verify)
                    </button>
                    
                    <p class="mt-3 text-center text-xs text-gray-600">
                        <x-icon name="lock" class="w-3.5 h-3.5 inline-block align-[-2px] mr-0.5" /> Pembayaran aman & terenkripsi oleh Midtrans
                    </p>
                    <p class="mt-2 text-center text-xs font-semibold text-emerald-700">Terverifikasi otomatis &mdash; tidak perlu upload bukti.</p>
                </div>
                @endif
                </div>

                <div id="panel-manual" class="hidden">
                {{-- Divider --}}
                @if(config('services.midtrans.enabled'))
                <div class="relative mb-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center">
                        <span class="bg-white px-4 text-sm text-gray-500">atau transfer manual</span>
                    </div>
                </div>
                @endif
                
                {{-- Transfer Bank (conditional: bank account / QR / empty) --}}
                <div class="mb-4 rounded-xl border border-emerald-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100">
                            <x-icon name="bank" class="w-5 h-5 text-blue-600" />
                        </div>
                        <div>
                            <h4 class="font-bold text-emerald-950">Transfer Bank</h4>
                            <p class="text-sm text-gray-600">Transfer manual lalu upload bukti</p>
                        </div>
                    </div>
                    
                    @php($manualPayment = \App\Models\Setting::manualPaymentDetails())
                    
                    <div class="space-y-3">
                        @if($manualPayment['account_number'])
                        {{-- Case 1: Ada nomor rekening → Tampilkan detail bank --}}
                        <div class="rounded-xl bg-emerald-50/60 p-4">
                            <p class="text-sm text-gray-600">Transfer ke rekening:</p>
                            <p class="mt-2 font-mono text-lg font-bold text-emerald-950">{{ $manualPayment['account_number'] }}</p>
                            <p class="mt-1 text-sm text-gray-600">a.n. {{ $manualPayment['account_holder'] }}</p>
                            <p class="mt-1 text-sm text-gray-600">{{ $manualPayment['bank_name'] }}</p>
                        </div>
                        
                        <button type="button" 
                                data-copy="{{ $manualPayment['account_number'] }}"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm font-semibold text-gray-700 transition hover:bg-emerald-50/60">
                            <x-icon name="document" class="w-4 h-4 inline-block align-[-3px] mr-0.5" /> Salin Nomor Rekening
                        </button>
                        
                        @elseif($manualPayment['qr_url'])
                        {{-- Case 2: Tidak ada rekening tapi ada QR → Tampilkan QR code --}}
                        <div class="rounded-xl bg-emerald-50/60 p-4 text-center">
                            <p class="text-sm text-gray-600 mb-3">Scan QR code untuk pembayaran:</p>
                            <img src="{{ $manualPayment['qr_url'] }}" alt="QR Code Pembayaran" 
                                 class="mx-auto w-48 h-48 object-contain rounded-lg border border-emerald-200 bg-white p-2">
                            <p class="mt-2 text-xs text-gray-500">Scan dengan bank app atau QRIS scanner</p>
                        </div>
                        @else
                        {{-- Case 3: Tidak ada keduanya → Tampilkan instruksi hubungi admin --}}
                        <div class="rounded-xl bg-amber-50/60 p-4 text-center">
                            <p class="text-sm text-amber-700 font-medium">
                                <x-icon name="info" class="w-5 h-5 inline-block align-[-3px] mr-1" />
                                Pembayaran manual belum tersedia
                            </p>
                            <p class="mt-2 text-sm text-amber-800">
                                Silakan hubungi admin untuk informasi pembayaran.
                            </p>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Upload Bukti --}}
                <div class="rounded-xl border border-emerald-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100">
                            <x-icon name="upload" class="w-5 h-5 text-emerald-600" />
                        </div>
                        <div>
                            <h4 class="font-bold text-emerald-950">Upload Bukti Transfer</h4>
                            <p class="text-sm text-gray-600">Upload bukti pembayaran Anda</p>
                        </div>
                    </div>
                    
                    <form id="upload-proof-form" class="space-y-4">
                        <div>
                            <label class="block">
                                <span class="sr-only">Pilih file bukti transfer</span>
                                <input type="file" 
                                       id="proof-file"
                                       accept="image/*"
                                       class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100">
                            </label>
                            <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG (max 2MB)</p>
                        </div>
                        
                        <div id="upload-preview" class="hidden">
                            <img id="preview-image" class="max-h-48 rounded-lg border border-emerald-100" alt="Preview">
                        </div>
                        
                        <button type="submit" 
                                id="upload-btn"
                                disabled
                                class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-gray-300">
                            <x-icon name="upload" class="w-4 h-4 inline-block align-[-3px] mr-1" /><span id="upload-btn-label">Upload Bukti Pembayaran</span>
                        </button>
                    </form>
                </div>

            {{-- WhatsApp Confirmation --}}
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-6">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white">
                        <x-icon name="chat-bubble" class="w-5 h-5" />
                    </div>
                    <div class="flex-1">
                        <h4 class="font-bold text-blue-900">Konfirmasi via WhatsApp</h4>
                        <p class="mt-1 text-sm text-blue-800">
                            Setelah transfer, konfirmasi via WhatsApp untuk proses verifikasi yang lebih cepat.
                        </p>
                        <a href="https://wa.me/{{ '62' . ltrim(preg_replace('/\D/', '', (string) config('services.payment.whatsapp', '6281234567890')), '0') }}?text=Halo, saya ingin konfirmasi pembayaran untuk booking SIRES-XXXX" 
                           target="_blank"
                           class="mt-3 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                            <x-icon name="chat-bubble" class="w-4 h-4" /> Konfirmasi WhatsApp
                        </a>
                    </div>
                </div>
                </div>
            </div>

            {{-- Back to Home --}}
            <div class="mt-6 text-center">
                <a href="/" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-600 transition hover:text-emerald-950">
                    ← Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

</div>

<script>
// State
const state = {
    selectedUnit: null,
    selectedTiket: null,
    units: [],
    tikets: [],
    ticketQty: 1,
    currentTab: '{{ $ticketTabActive ? 'tiket' : 'unit' }}',
    currentOrderCode: null,
    paymentMethod: 'manual'
};

// DOM elements
const unitGrid = document.getElementById('unit-grid');
const tiketGrid = document.getElementById('tiket-grid');
const scheduleSection = document.getElementById('schedule-section');
const packageSection = document.getElementById('package-section');
const checkOutContainer = document.getElementById('check-out-date-container');
const submitBtn = document.getElementById('submit-btn');
const tiketSubmitBtn = document.getElementById('tiket-submit-btn');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    initializeDates();
    loadUnits().then(() => {
        // Pre-select unit dari ?unit_id= (kartu unit beranda / tombol "Pesan Lagi").
        const unitId = parseInt(new URLSearchParams(window.location.search).get('unit_id') ?? '', 10);
        if (!Number.isNaN(unitId) && unitId > 0) {
            const unit = state.units.find(u => u.id === unitId);
            if (unit) selectUnit(unitId);
        }
    });
    loadTikets();
    setupEventListeners();
    
    // Check if there's an order_code parameter (from /pembayaran/{orderCode} redirect)
    const urlParams = new URLSearchParams(window.location.search);
    const orderCode = urlParams.get('order_code');

    // ?tab=tiket (redirect /tiket & "Pesan Lagi" tanpa unit) — buka tab tiket.
    if (!orderCode && urlParams.get('tab') === 'tiket') {
        switchTab('tiket');
    }
    
    if (orderCode) {
        // Automatically show payment section
        state.currentOrderCode = orderCode;
        loadPaymentInfo(orderCode);
        
        // Hide forms and show payment section
        document.getElementById('unit-form').classList.add('hidden');
        document.getElementById('tiket-form').classList.add('hidden');
        document.getElementById('step-indicator').classList.add('hidden');
        document.getElementById('payment-section').classList.remove('hidden');
        selectPaymentMethod(document.getElementById('pay-method-midtrans') ? 'midtrans' : 'manual');
    }
});

// Tab switching
function switchTab(tab) {
    const tiketTab = document.getElementById('tab-tiket');
    // Setelah masuk mode sewa, opsi tiket sengaja disembunyikan.
    if (tab === 'tiket' && (!tiketTab || tiketTab.hasAttribute('hidden'))) {
        return;
    }

    state.currentTab = tab;
    
    const unitForm = document.getElementById('unit-form');
    const tiketForm = document.getElementById('tiket-form');
    const unitTab = document.getElementById('tab-unit');
    
    if (tab === 'unit') {
        unitForm.classList.remove('hidden');
        tiketForm.classList.add('hidden');
        unitTab.className = 'flex-1 rounded-lg px-4 py-2.5 text-sm font-semibold transition bg-white text-emerald-700 shadow-sm';
        if (tiketTab) {
            tiketTab.className = 'flex-1 rounded-lg px-4 py-2.5 text-sm font-semibold transition text-gray-600 hover:text-emerald-950';
        }
    } else {
        unitForm.classList.add('hidden');
        tiketForm.classList.remove('hidden');
        unitTab.className = 'flex-1 rounded-lg px-4 py-2.5 text-sm font-semibold transition text-gray-600 hover:text-emerald-950';
        if (tiketTab) {
            tiketTab.className = 'flex-1 rounded-lg px-4 py-2.5 text-sm font-semibold transition bg-white text-emerald-700 shadow-sm';
        }
    }

    updateStepLabels();

    // Update URL without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.pushState({}, '', url);
}

// Initialize dates
function initializeDates() {
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    const checkInInput = document.getElementById('check-in-date');
    const checkOutInput = document.getElementById('check-out-date');
    const tiketDateInput = document.getElementById('tiket-date');
    
    checkInInput.value = formatDate(today);
    checkInInput.min = formatDate(today);
    checkOutInput.value = formatDate(tomorrow);
    checkOutInput.min = formatDate(tomorrow);
    
    tiketDateInput.value = formatDate(today);
    tiketDateInput.min = formatDate(today);
    
    checkInInput.addEventListener('change', validateDates);
    checkOutInput.addEventListener('change', validateDates);
    // Ganti tanggal tiket → harga weekend/normal & summary ikut perbarui.
    tiketDateInput.addEventListener('change', () => {
        renderTikets();
        updateTiketSummary();
    });
}

function formatDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function validateDates() {
    const checkIn = document.getElementById('check-in-date').value;
    const checkOut = document.getElementById('check-out-date').value;
    
    if (checkIn && checkOut) {
        const checkInDate = new Date(checkIn);
        const checkOutDate = new Date(checkOut);
        
        if (checkOutDate <= checkInDate) {
            const newCheckOut = new Date(checkInDate);
            newCheckOut.setDate(newCheckOut.getDate() + 1);
            document.getElementById('check-out-date').value = formatDate(newCheckOut);
        }
    }
    
    updateStepIndicators();
    updateSubmitButton();
}

// Load units
async function loadUnits() {
    try {
        const response = await fetch('/api/units');
        const data = await response.json();
        state.units = data.data || [];
        renderUnits();
    } catch (error) {
        console.error('Failed to load units:', error);
        unitGrid.innerHTML = '<div class="col-span-full text-center py-8 text-red-600">Gagal memuat unit</div>';
    }
}

function renderUnits() {
    unitGrid.innerHTML = state.units.map(unit => `
        <button 
            type="button"
            data-unit-id="${unit.id}"
            class="unit-card rounded-xl border-2 border-emerald-100 bg-white p-4 text-left transition hover:border-emerald-300 hover:shadow-md ${state.selectedUnit?.id === unit.id ? 'border-emerald-500 bg-emerald-50' : ''}"
        >
            <div class="mb-3 aspect-video overflow-hidden rounded-lg bg-gray-100">
                ${unit.images?.[0]?.url 
                    ? `<img src="${unit.images[0].url}" alt="${unit.name}" class="h-full w-full object-cover outline outline-1 -outline-offset-1 outline-black/10" loading="lazy">`
                    : '<div class="flex h-full items-center justify-center"><svg class="w-12 h-12 text-emerald-600 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4L3 20h18L12 4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l3-5 3 5"/></svg></div>'
                }
            </div>
            <h3 class="mb-1 font-semibold text-emerald-950">${unit.name}</h3>
            <p class="mb-2 text-sm text-gray-600">${unit.capacity} orang</p>
            <p class="text-lg font-bold text-emerald-600">Rp ${formatPrice(unit.price)}</p>
        </button>
    `).join('');

    document.querySelectorAll('.unit-card').forEach(card => {
        card.addEventListener('click', () => selectUnit(parseInt(card.dataset.unitId)));
    });
}

function selectUnit(unitId) {
    state.selectedUnit = state.units.find(u => u.id === unitId);
    renderUnits();

    // Mode sewa: tombol/opsi pembelian tiket tidak boleh muncul lagi.
    document.getElementById('tab-tiket')?.setAttribute('hidden', '');
    
    const isPackaged = ['glamping', 'aula'].includes(state.selectedUnit.type);
    const isGlamping = state.selectedUnit.type === 'glamping';
    
    // Show step indicator
    document.getElementById('step-indicator').classList.remove('hidden');
    updateStepLabels();

    // Update step indicators
    updateStepIndicators();
    
    // Show schedule section
    scheduleSection.classList.remove('hidden');

    // HP: form data pemesan dibuka lewat tombol "Lanjut", bukan langsung.
    document.getElementById('unit-next-btn')?.classList.remove('hidden');

    if (isPackaged) {
        packageSection.classList.remove('hidden');
        checkOutContainer.classList.add('hidden');
        loadPackages();
    } else {
        packageSection.classList.add('hidden');
        checkOutContainer.classList.remove('hidden');
        // Show data section immediately for non-packaged units
        document.getElementById('data-section').classList.remove('hidden');
        updateStepIndicators();
    }
    
    // Show family booking section only for glamping
    const familySection = document.getElementById('family-booking-section');
    if (isGlamping) {
        familySection.classList.remove('hidden');
    } else {
        familySection.classList.add('hidden');
        // Reset family booking fields
        document.getElementById('is-family-booking').checked = false;
        document.getElementById('family-booking-details').classList.add('hidden');
    }
    
    updateSubmitButton();
}

// Label indikator mengikuti tab yang aktif (unit vs tiket).
function updateStepLabels() {
    const labels = state.currentTab === 'tiket'
        ? ['Pilih Tiket', 'Data Pembeli', 'Pembayaran']
        : ['Pilih Unit', 'Jadwal', 'Data'];

    ['step-1-label', 'step-2-label', 'step-3-label'].forEach((id, i) => {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = labels[i];
        }
    });
}

// Update step indicators
function updateStepIndicators() {
    const step1 = document.getElementById('step-1-indicator');
    const step2 = document.getElementById('step-2-indicator');
    const step3 = document.getElementById('step-3-indicator');
    const isTiket = state.currentTab === 'tiket';

    const light = (el) => {
        el.classList.remove('opacity-50');
        el.querySelector('div').classList.remove('bg-gray-300');
        el.querySelector('div').classList.add('bg-emerald-600');
    };

    // Step 1: pilihan dibuat (unit / tiket)
    if (isTiket ? state.selectedTiket : state.selectedUnit) {
        light(step1);
    }

    // Step 2: jadwal dipilih (unit) atau data pembeli dibuka (tiket)
    const step2Done = isTiket
        ? getComputedStyle(document.getElementById('tiket-step-2')).display !== 'none'
        : (() => {
            const isPackaged = state.selectedUnit && ['glamping', 'aula'].includes(state.selectedUnit.type);
            return (isPackaged && document.getElementById('package-select').value)
                || (!isPackaged && document.getElementById('check-out-date').value);
        })();
    if (step2Done) {
        light(step2);
    }

    // Step 3: data terisi (unit). Tiket: indikator pembayaran disembunyikan
    // saat masuk pembayaran, jadi tidak perlu dinyalakan di sini.
    if (!isTiket && getComputedStyle(document.getElementById('data-section')).display !== 'none') {
        light(step3);
    }
}

async function loadPackages() {
    if (!state.selectedUnit) return;
    
    try {
        const endpoint = state.selectedUnit.type === 'glamping' 
            ? '/api/glamping-packages' 
            : '/api/aula-packages';
        
        const response = await fetch(endpoint);
        const data = await response.json();
        const packages = data.data || [];
        
        const select = document.getElementById('package-select');
        select.innerHTML = '<option value="">-- Pilih paket --</option>';
        
        packages.forEach(pkg => {
            const option = document.createElement('option');
            option.value = pkg.id;
            option.textContent = `${pkg.name} - Rp ${formatPrice(pkg.price)} (${pkg.duration_hours} jam)`;
            option.dataset.duration = pkg.duration_hours;
            select.appendChild(option);
        });
        
        select.addEventListener('change', () => {
            const selected = select.options[select.selectedIndex];
            if (selected.dataset.duration) {
                document.getElementById('package-duration').textContent = selected.dataset.duration;
                document.getElementById('package-info').classList.remove('hidden');
            }
            
            // Show data section when package is selected
            if (select.value) {
                document.getElementById('data-section').classList.remove('hidden');
            }
            
            updateStepIndicators();
            updateSubmitButton();
        });
    } catch (error) {
        console.error('Failed to load packages:', error);
    }
}

// Load tickets
async function loadTikets() {
    try {
        const response = await fetch('/api/tickets');
        const data = await response.json();
        state.tikets = data.data || [];
        renderTikets();
    } catch (error) {
        console.error('Failed to load tickets:', error);
        tiketGrid.innerHTML = '<div class="col-span-full text-center py-8 text-red-600">Gagal memuat tiket</div>';
    }
}

function renderTikets() {
    if (state.tikets.length === 0) {
        tiketGrid.innerHTML = '<div class="col-span-full text-center py-8 text-gray-600">Belum ada tiket tersedia</div>';
        return;
    }
    
    tiketGrid.innerHTML = state.tikets.map(tiket => `
        <button 
            type="button"
            data-tiket-id="${tiket.id}"
            class="tiket-card rounded-xl border-2 border-emerald-100 bg-white p-4 text-left transition hover:border-emerald-300 hover:shadow-md ${state.selectedTiket?.id === tiket.id ? 'border-emerald-500 bg-emerald-50' : ''}"
        >
            <div class="mb-3 aspect-video overflow-hidden rounded-lg bg-gray-100">
                ${tiket.images?.[0]?.url 
                    ? `<img src="${tiket.images[0].url}" alt="${tiket.name}" class="h-full w-full object-cover outline outline-1 -outline-offset-1 outline-black/10" loading="lazy">`
                    : '<div class="flex h-full items-center justify-center"><svg class="w-12 h-12 text-emerald-600 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg></div>'
                }
            </div>
            <h3 class="mb-1 font-semibold text-emerald-950">${tiket.name}</h3>
            <p class="text-lg font-bold text-emerald-600">Rp ${formatPrice(effectivePrice(tiket, document.getElementById('tiket-date')?.value || ''))}</p>
            ${tiket.weekend_price !== null && tiket.weekend_price !== undefined && Number(tiket.weekend_price) !== Number(tiket.price) ? '<p class="text-[10px] font-semibold text-amber-600">🌞 Harga weekend berlaku Jumat–Minggu</p>' : ''}
            <p class="mt-1 text-xs text-gray-500">Stok: ${tiket.stock}</p>
        </button>
    `).join('');

    document.querySelectorAll('.tiket-card').forEach(card => {
        card.addEventListener('click', () => selectTiket(parseInt(card.dataset.tiketId)));
    });
}

function selectTiket(tiketId) {
    state.selectedTiket = state.tikets.find(t => t.id === tiketId);
    renderTikets();
    updateTiketSummary();
    updateTiketSubmitButton();

    // Indikator langkah ikut aktif untuk alur tiket.
    document.getElementById('step-indicator').classList.remove('hidden');
    updateStepLabels();
    updateStepIndicators();

    // HP: lanjut ke data pembeli setelah tiket dipilih.
    document.getElementById('tiket-next-btn')?.classList.remove('hidden');
}

// Update ticket summary
function updateTiketSummary() {
    const summary = document.getElementById('tiket-summary');
    const totalEl = document.getElementById('tiket-total');

    if (state.selectedTiket) {
        // Harga efektif tanggal tiket (weekend_price Jumat–Minggu) — sama
        // persis dengan perhitungan server (Product::priceForDate).
        const unitPrice = effectivePrice(state.selectedTiket, document.getElementById('tiket-date').value);
        const total = unitPrice * state.ticketQty;
        totalEl.textContent = `Rp ${formatPrice(total)}`;
        summary.classList.remove('hidden');
    } else {
        summary.classList.add('hidden');
    }
}

// Harga efektif sesuai tanggal: weekend_price (Jumat–Minggu) bila terisi,
// selain itu harga normal. String tanggal-only di-parse UTC agar hari tidak geser.
function effectivePrice(item, dateStr) {
    const regular = Number(item.price) || 0;
    const weekend = (item.weekend_price !== null && item.weekend_price !== undefined) ? Number(item.weekend_price) : null;

    if (weekend === null || !dateStr) {
        return regular;
    }

    const dayOfWeek = new Date(dateStr + 'T00:00:00Z').getUTCDay(); // 0=Minggu, 5=Jumat, 6=Sabtu

    return [0, 5, 6].includes(dayOfWeek) ? weekend : regular;
}

// Quantity controls
function setupEventListeners() {
    document.getElementById('qty-minus').addEventListener('click', () => {
        if (state.ticketQty > 1) {
            state.ticketQty--;
            document.getElementById('qty-display').textContent = state.ticketQty;
            updateTiketSummary();
        }
    });
    
    document.getElementById('qty-plus').addEventListener('click', () => {
        // Backend limit: 1 tiket per order
        if (state.selectedTiket && state.ticketQty < 1) {
            state.ticketQty++;
            document.getElementById('qty-display').textContent = state.ticketQty;
            updateTiketSummary();
        }
    });

    // Langkah HP: pilihan → data pembeli
    document.getElementById('unit-next-btn')?.addEventListener('click', () => {
        document.getElementById('unit-step-1').classList.add('hidden');
        document.getElementById('unit-step-2').classList.remove('hidden');
        document.getElementById('data-section').classList.remove('hidden');
        updateStepIndicators();
        document.getElementById('unit-step-2').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    document.getElementById('tiket-next-btn')?.addEventListener('click', () => {
        document.getElementById('tiket-step-1').classList.add('hidden');
        document.getElementById('tiket-step-2').classList.remove('hidden');
        updateStepIndicators();
        document.getElementById('tiket-step-2').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // Pilihan metode pembayaran
    document.getElementById('pay-method-midtrans')?.addEventListener('click', () => selectPaymentMethod('midtrans'));
    document.getElementById('pay-method-manual')?.addEventListener('click', () => selectPaymentMethod('manual'));

    // Form submissions
    document.getElementById('booking-form').addEventListener('submit', submitBooking);
    document.getElementById('ticket-form').addEventListener('submit', submitTicket);

    // Input listeners
    document.getElementById('nama').addEventListener('input', updateSubmitButton);
    document.getElementById('whatsapp').addEventListener('input', updateSubmitButton);
    document.getElementById('tiket-nama').addEventListener('input', updateTiketSubmitButton);
    document.getElementById('tiket-whatsapp').addEventListener('input', updateTiketSubmitButton);
    document.getElementById('tiket-date').addEventListener('input', updateTiketSubmitButton);
    
    // Family booking checkbox
    document.getElementById('is-family-booking').addEventListener('change', (e) => {
        const details = document.getElementById('family-booking-details');
        if (e.target.checked) {
            details.classList.remove('hidden');
            // Add validation listeners to family booking fields
            setupFamilyBookingValidation();
        } else {
            details.classList.add('hidden');
        }
        updateSubmitButton();
    });
}

// Setup family booking field validation
function setupFamilyBookingValidation() {
    const ktpNumber = document.getElementById('ktp-number');
    const ktpName = document.getElementById('ktp-name');
    const marriageCertNumber = document.getElementById('marriage-cert-number');
    const marriageDate = document.getElementById('marriage-date');
    
    // KTP Number validation
    ktpNumber.addEventListener('input', () => {
        const value = ktpNumber.value.trim();
        const errorEl = document.getElementById('ktp-number-error');
        
        if (value && !/^[0-9]{16}$/.test(value)) {
            errorEl.classList.remove('hidden');
            ktpNumber.classList.add('border-red-500');
        } else {
            errorEl.classList.add('hidden');
            ktpNumber.classList.remove('border-red-500');
        }
        updateSubmitButton();
    });
    
    // KTP Name validation
    ktpName.addEventListener('input', () => {
        const value = ktpName.value.trim();
        const errorEl = document.getElementById('ktp-name-error');
        
        if (!value) {
            errorEl.classList.remove('hidden');
            ktpName.classList.add('border-red-500');
        } else {
            errorEl.classList.add('hidden');
            ktpName.classList.remove('border-red-500');
        }
        updateSubmitButton();
    });
    
    // Marriage Certificate Number validation
    marriageCertNumber.addEventListener('input', () => {
        const value = marriageCertNumber.value.trim();
        const errorEl = document.getElementById('marriage-cert-error');
        
        if (!value) {
            errorEl.classList.remove('hidden');
            marriageCertNumber.classList.add('border-red-500');
        } else {
            errorEl.classList.add('hidden');
            marriageCertNumber.classList.remove('border-red-500');
        }
        updateSubmitButton();
    });
    
    // Marriage Date validation
    marriageDate.addEventListener('change', () => {
        const value = marriageDate.value;
        const errorEl = document.getElementById('marriage-date-error');
        
        if (!value) {
            errorEl.classList.remove('hidden');
            marriageDate.classList.add('border-red-500');
        } else {
            errorEl.classList.add('hidden');
            marriageDate.classList.remove('border-red-500');
        }
        updateSubmitButton();
    });
}

function updateSubmitButton() {
    const nama = document.getElementById('nama').value.trim();
    const whatsapp = document.getElementById('whatsapp').value.trim();
    const checkIn = document.getElementById('check-in-date').value;
    
    const isPackaged = state.selectedUnit && ['glamping', 'aula'].includes(state.selectedUnit.type);
    const isGlamping = state.selectedUnit && state.selectedUnit.type === 'glamping';
    const isFamilyBooking = document.getElementById('is-family-booking')?.checked || false;
    
    let isValid = false;
    
    if (isPackaged) {
        const packageId = document.getElementById('package-select').value;
        isValid = nama && whatsapp && checkIn && packageId;
        
        // Validate family booking fields if required
        if (isGlamping && isFamilyBooking && isValid) {
            const ktpNumber = document.getElementById('ktp-number').value.trim();
            const ktpName = document.getElementById('ktp-name').value.trim();
            const marriageCertNumber = document.getElementById('marriage-cert-number').value.trim();
            const marriageDate = document.getElementById('marriage-date').value;
            
            isValid = ktpNumber && ktpName && marriageCertNumber && marriageDate;
        }
    } else {
        const checkOut = document.getElementById('check-out-date').value;
        if (checkIn && checkOut) {
            const checkInDate = new Date(checkIn);
            const checkOutDate = new Date(checkOut);
            isValid = nama && whatsapp && checkOutDate > checkInDate;
        }
    }
    
    submitBtn.disabled = !isValid;
}

function updateTiketSubmitButton() {
    const nama = document.getElementById('tiket-nama').value.trim();
    const whatsapp = document.getElementById('tiket-whatsapp').value.trim();
    const date = document.getElementById('tiket-date').value;
    
    tiketSubmitBtn.disabled = !(state.selectedTiket && nama && whatsapp && date);
}

function formatPrice(price) {
    return new Intl.NumberFormat('id-ID').format(price);
}

// Submit booking
async function submitBooking(e) {
    e.preventDefault();
    
    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';

    const isPackaged = ['glamping', 'aula'].includes(state.selectedUnit.type);
    const isGlamping = state.selectedUnit.type === 'glamping';
    const isFamilyBooking = document.getElementById('is-family-booking')?.checked || false;
    const checkIn = document.getElementById('check-in-date').value;
    
    const requestBody = {
        unit_id: state.selectedUnit.id,
        visitor_name: document.getElementById('nama').value,
        visitor_whatsapp: document.getElementById('whatsapp').value,
        visitor_email: document.getElementById('email').value || null,
        check_in_date: checkIn,
        quantity: 1,
        voucher_code: (document.getElementById('unit-voucher')?.value || '').trim() || null,
    };
    
    if (isPackaged) {
        requestBody.package_id = document.getElementById('package-select').value;
    } else {
        requestBody.check_out_date = document.getElementById('check-out-date').value;
    }
    
    // Add family booking data if applicable
    if (isGlamping && isFamilyBooking) {
        requestBody.is_family_booking = true;
        requestBody.ktp_number = document.getElementById('ktp-number').value;
        requestBody.ktp_name = document.getElementById('ktp-name').value;
        requestBody.marriage_certificate_number = document.getElementById('marriage-cert-number').value;
        requestBody.marriage_date = document.getElementById('marriage-date').value;
    }

    try {
        const response = await fetch('/api/reservations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(requestBody)
        });

        const data = await response.json();

        if (response.ok) {
            showSuccess(data.order_code);
        } else {
            throw new Error(data.message || 'Gagal membuat booking');
        }
    } catch (error) {
        alert('Gagal: ' + error.message);
        submitBtn.disabled = false;
        submitBtn.textContent = 'Konfirmasi Booking';
    }
}

// Submit ticket
async function submitTicket(e) {
    e.preventDefault();
    
    tiketSubmitBtn.disabled = true;
    tiketSubmitBtn.textContent = 'Memproses...';

    try {
        // Tiket sebagai addons, bukan product_id langsung
        const response = await fetch('/api/reservations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                // Tidak ada unit_id untuk tiket saja
                addons: [
                    { 
                        product_id: state.selectedTiket.id, 
                        quantity: state.ticketQty 
                    }
                ],
                visitor_name: document.getElementById('tiket-nama').value,
                visitor_whatsapp: document.getElementById('tiket-whatsapp').value,
                check_in_date: document.getElementById('tiket-date').value,
                voucher_code: (document.getElementById('tiket-voucher')?.value || '').trim() || null
            })
        });

        const data = await response.json();

        if (response.ok) {
            showSuccess(data.order_code);
        } else {
            throw new Error(data.message || 'Gagal membeli tiket');
        }
    } catch (error) {
        alert('Gagal: ' + error.message);
        tiketSubmitBtn.disabled = false;
        tiketSubmitBtn.textContent = 'Bayar Sekarang';
    }
}

function showSuccess(orderCode) {
    // Hide forms
    document.getElementById('unit-form').classList.add('hidden');
    document.getElementById('tiket-form').classList.add('hidden');
    document.getElementById('step-indicator').classList.add('hidden');

    // Show payment section
    const paymentSection = document.getElementById('payment-section');
    paymentSection.classList.remove('hidden');
    selectPaymentMethod(document.getElementById('pay-method-midtrans') ? 'midtrans' : 'manual');
    
    // Store order code
    state.currentOrderCode = orderCode;
    
    // Load payment info
    loadPaymentInfo(orderCode);
}

async function loadPaymentInfo(orderCode) {
    try {
        const response = await fetch(`/api/reservations/${orderCode}/payment`, {
            headers: { 'Accept': 'application/json' }
        });
        
        if (!response.ok) {
            throw new Error('Gagal memuat info pembayaran');
        }
        
        const data = await response.json();
        
        // Update payment section with order details
        document.getElementById('payment-order-code').textContent = orderCode;
        document.getElementById('payment-total').textContent = `Rp ${formatPrice(data.reservation.total_price)}`;

        // Diskon voucher (jika ada) — total di atas sudah bersih dari diskon.
        const discountEl = document.getElementById('payment-discount');
        if (discountEl) {
            if (Number(data.reservation.discount_amount) > 0) {
                discountEl.textContent = `🎟️ Hemat Rp ${formatPrice(data.reservation.discount_amount)} dengan voucher ${data.reservation.voucher_code ?? ''}`;
                discountEl.classList.remove('hidden');
            } else {
                discountEl.classList.add('hidden');
            }
        }
        
    } catch (error) {
        console.error('Error loading payment info:', error);
    }
}

// ================= PAYMENT SECTION FUNCTIONS =================

// Metode aktif: Midtrans = auto verify (tanpa upload bukti), manual = upload.
function selectPaymentMethod(method) {
    const hasMidtrans = document.getElementById('pay-method-midtrans') !== null;
    const auto = hasMidtrans && method === 'midtrans';
    const mid = document.getElementById('pay-method-midtrans');
    const manual = document.getElementById('pay-method-manual');

    document.getElementById('panel-midtrans')?.classList.toggle('hidden', !auto);
    document.getElementById('panel-manual')?.classList.toggle('hidden', auto);

    const setButton = (btn, active, activeColor) => {
        if (!btn) {
            return;
        }
        btn.classList.toggle('bg-white', active);
        btn.classList.toggle('shadow-sm', active);
        btn.classList.toggle('text-gray-600', !active);
        btn.classList.toggle('text-purple-700', active && activeColor === 'purple');
        btn.classList.toggle('text-emerald-700', active && activeColor === 'emerald');
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    };

    setButton(mid, auto, 'purple');
    setButton(manual, !auto, 'emerald');

    state.paymentMethod = auto ? 'midtrans' : 'manual';
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert('Nomor rekening disalin: ' + text);
    }).catch(() => {
        alert('Gagal menyalin nomor rekening');
    });
}

// Setup upload proof form
document.addEventListener('DOMContentLoaded', () => {
    const proofFileInput = document.getElementById('proof-file');
    const uploadBtn = document.getElementById('upload-btn');
    const uploadLabel = document.getElementById('upload-btn-label');
    const preview = document.getElementById('upload-preview');
    const previewImage = document.getElementById('preview-image');
    const uploadForm = document.getElementById('upload-proof-form');
    
    if (proofFileInput) {
        proofFileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                // Validate file size (2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file maksimal 2MB');
                    proofFileInput.value = '';
                    return;
                }
                
                // Show preview
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewImage.src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
                
                // Enable upload button
                uploadBtn.disabled = false;
            }
        });
    }
    
    if (uploadForm) {
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const file = proofFileInput.files[0];
            if (!file || !state.currentOrderCode) return;
            
            uploadBtn.disabled = true;
            uploadLabel.textContent = 'Mengupload...';
            
            try {
                const formData = new FormData();
                formData.append('proof_image', file);
                formData.append('order_code', state.currentOrderCode);
                
                const response = await fetch('/api/payments/upload', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (response.ok) {
                    alert('Bukti pembayaran berhasil diupload! Tim kami akan memverifikasi pembayaran Anda.');
                    
                    // Update UI
                    uploadForm.reset();
                    preview.classList.add('hidden');
                    uploadLabel.textContent = 'Bukti Terupload';
                    
                    // Update WhatsApp link with actual order code
                    const waLink = document.querySelector('a[href*="wa.me"]');
                    if (waLink) {
                        const waText = `Halo, saya ingin konfirmasi pembayaran untuk booking ${state.currentOrderCode}`;
                        waLink.href = `https://wa.me/${waLink.href.split('?')[1].split('=')[1]}?text=${encodeURIComponent(waText)}`;
                    }
                } else {
                    throw new Error(data.message || 'Gagal mengupload bukti pembayaran');
                }
            } catch (error) {
                console.error('Upload error:', error);
                alert('Gagal mengupload: ' + error.message);
                uploadBtn.disabled = false;
                uploadLabel.textContent = 'Upload Bukti Pembayaran';
            }
        });
    }
});


// ================= MIDTRANS PAYMENT =================

async function payWithMidtrans() {
    if (!state.currentOrderCode) {
        alert('Order code tidak ditemukan. Silakan refresh halaman.');
        return;
    }
    
    const btn = document.getElementById('midtrans-pay-btn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳ Memproses...';
    
    try {
        const response = await fetch('/api/payments/midtrans/create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                order_code: state.currentOrderCode
            })
        });
        
        const data = await response.json();
        
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Gagal membuat transaksi Midtrans');
        }
        
        // Load Midtrans Snap JS dynamically
        await loadSnapScript(data.snap_js_url);
        
        // Open Midtrans Snap popup
        window.snap.pay(data.snap_token, {
            onSuccess: function(result) {
                alert('Pembayaran berhasil!\n\nE-ticket akan dikirim ke WhatsApp Anda dalam beberapa saat.');
                btn.disabled = false;
                btn.innerHTML = originalText;
                
                // Refresh payment info
                setTimeout(() => {
                    loadPaymentInfo(state.currentOrderCode);
                }, 1000);
            },
            onPending: function(result) {
                alert('Pembayaran sedang diproses...\n\nKami akan mengirim notifikasi setelah pembayaran terverifikasi.');
                btn.disabled = false;
                btn.innerHTML = originalText;
            },
            onError: function(result) {
                alert('Pembayaran gagal: ' + (result.status_message || 'Silakan coba lagi atau gunakan metode lain.'));
                btn.disabled = false;
                btn.innerHTML = originalText;
            },
            onClose: function() {
                console.log('User closed the Midtrans popup');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
        
    } catch (error) {
        console.error('Midtrans error:', error);
        alert(error.message);
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

function loadSnapScript(url) {
    return new Promise((resolve, reject) => {
        // Check if already loaded
        if (window.snap) {
            resolve();
            return;
        }
        
        const script = document.createElement('script');
        script.src = url;
        script.onload = () => {
            console.log('Midtrans Snap JS loaded');
            resolve();
        };
        script.onerror = () => {
            reject(new Error('Gagal memuat Midtrans Snap JS'));
        };
        document.body.appendChild(script);
    });
}


// ================= EVENT WIRING (tanpa inline handler di view) =================
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('tab-unit')?.addEventListener('click', () => switchTab('unit'));
    document.getElementById('tab-tiket')?.addEventListener('click', () => switchTab('tiket'));
    document.getElementById('midtrans-pay-btn')?.addEventListener('click', payWithMidtrans);
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', () => copyToClipboard(btn.dataset.copy));
    });
});

</script>
@endsection
