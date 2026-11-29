@extends('layouts.admin')
@section('page-title', 'Daftar Reservasi')

@push('head')
<style>
    @keyframes resvFadeUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .resv-anim { opacity: 0; animation: resvFadeUp .5s ease-out forwards; }
    @media (prefers-reduced-motion: reduce) {
        .resv-anim { animation: none; opacity: 1; }
    }
</style>
@endpush

@section('content')
@php
    $statusMeta = function (string $status): array {
        return match ($status) {
            'paid' => ['label' => 'Lunas', 'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500', 'soft' => 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500', 'soft' => 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
            'pending' => ['label' => 'Menunggu Pembayaran', 'class' => 'bg-amber-100 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500', 'soft' => 'bg-amber-50 text-amber-700 ring-amber-100'],
            'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500', 'soft' => 'bg-amber-50 text-amber-700 ring-amber-100'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-100 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500', 'soft' => 'bg-rose-50 text-rose-700 ring-rose-100'],
            default => ['label' => ucwords(str_replace('_', ' ', $status)), 'class' => 'bg-gray-100 text-gray-600 border-gray-200', 'dot' => 'bg-gray-400', 'soft' => 'bg-gray-50 text-gray-600 ring-gray-100'],
        };
    };

    $waitingCount = (int) ($stats->waiting_count ?? 0);
@endphp

<div x-data="reservationPage()" class="space-y-4 sm:space-y-5">

    {{-- Hero --}}
    <section class="resv-anim relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6" style="animation-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="pointer-events-none absolute -right-20 -top-28 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 right-24 h-56 w-56 rounded-full bg-teal-300/10 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

        <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14">📋</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-lime-200">Manajemen Reservasi</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Daftar Reservasi</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">Kelola, cari, dan pantau seluruh reservasi tamu BUMDes Wisata Teduh.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-stretch gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10 text-sm">📊</span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold uppercase tracking-widest text-emerald-100/70">Total</span>
                        <span class="block text-sm font-extrabold tabular-nums">{{ number_format((int) ($stats->total_count ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-amber-400/15 px-3 py-2 ring-1 ring-amber-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold uppercase tracking-widest text-amber-100/80">Menunggu</span>
                        <span class="block text-sm font-extrabold tabular-nums text-amber-100">{{ number_format($waitingCount) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-emerald-400/15 px-3 py-2 ring-1 ring-emerald-300/30 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold uppercase tracking-widest text-emerald-100/80">Terkonfirmasi</span>
                        <span class="block text-sm font-extrabold tabular-nums text-emerald-100">{{ number_format((int) ($stats->confirmed_count ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-rose-400/10 px-3 py-2 ring-1 ring-rose-300/25 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-rose-300"></span>
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold uppercase tracking-widest text-rose-100/80">Dibatalkan</span>
                        <span class="block text-sm font-extrabold tabular-nums text-rose-100">{{ number_format((int) ($stats->cancelled_count ?? 0)) }}</span>
                    </span>
                </span>
                @if($waitingCount > 0)
                    <a href="{{ route('admin.verification') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-lime-400 px-3.5 py-2 text-xs font-extrabold text-emerald-950 shadow-lg shadow-lime-500/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-lime-300">
                        <span class="text-base">💳</span> Verifikasi
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Toolbar --}}
    <div class="resv-anim rounded-2xl border border-gray-200/80 bg-white p-4 shadow-sm" style="animation-delay: 80ms;">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative w-full lg:max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-gray-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" id="searchInput" x-model="query" @input="filterReservations()"
                       placeholder="Cari kode / nama / WhatsApp / unit..."
                       class="w-full rounded-xl border border-gray-200 bg-gray-50/60 py-2.5 pl-10 pr-10 text-sm font-medium text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                <button type="button" x-show="query.length > 0" x-cloak @click="query = ''; filterReservations()"
                        class="absolute inset-y-0 right-2.5 my-auto flex h-6 w-6 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Hapus pencarian">×</button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" @click="setStatus('')"
                        :class="statusFilter === '' ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-emerald-300 hover:text-emerald-700'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition-all duration-200">Semua</button>
                <button type="button" @click="setStatus('waiting')"
                        :class="statusFilter === 'waiting' ? 'border-amber-500 bg-amber-500 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-amber-300 hover:text-amber-700'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition-all duration-200">
                    <span class="h-1.5 w-1.5 rounded-full" :class="statusFilter === 'waiting' ? 'bg-white' : 'bg-amber-400'"></span>Menunggu
                </button>
                <button type="button" @click="setStatus('confirmed')"
                        :class="statusFilter === 'confirmed' ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-emerald-300 hover:text-emerald-700'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition-all duration-200">
                    <span class="h-1.5 w-1.5 rounded-full" :class="statusFilter === 'confirmed' ? 'bg-white' : 'bg-emerald-500'"></span>Terkonfirmasi
                </button>
                <button type="button" @click="setStatus('cancelled')"
                        :class="statusFilter === 'cancelled' ? 'border-rose-500 bg-rose-500 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-rose-300 hover:text-rose-600'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition-all duration-200">
                    <span class="h-1.5 w-1.5 rounded-full" :class="statusFilter === 'cancelled' ? 'bg-white' : 'bg-rose-400'"></span>Dibatalkan
                </button>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            <span class="text-base">✅</span>{{ session('success') }}
        </div>
    @endif
    @if(session('info'))
        <div class="flex items-center gap-2.5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800">
            <span class="text-base">ℹ️</span>{{ session('info') }}
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            <span class="text-base">⚠️</span>{{ session('error') }}
        </div>
    @endif

    {{-- Data card --}}
    <div class="resv-anim overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm" style="animation-delay: 160ms;">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 sm:px-5">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-sm ring-1 ring-emerald-100">🗂️</span>
                <div>
                    <p class="text-sm font-bold text-gray-800">Data Reservasi</p>
                    <p class="text-[10px] text-gray-400">Diurutkan dari reservasi terbaru</p>
                </div>
            </div>
            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-100">{{ number_format($reservations->total()) }} reservasi</span>
        </div>

        <div class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-sm" id="reservationTable">
                    <thead class="sticky top-0 z-[1] bg-gray-50/90 backdrop-blur">
                        <tr class="border-b border-gray-100 text-left text-[10px] font-bold uppercase tracking-wide text-gray-500">
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Tamu</th>
                            <th class="px-4 py-3">Unit / Paket</th>
                            <th class="px-4 py-3">Check-in</th>
                            <th class="px-4 py-3">Check-out</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($reservations as $r)
                            @php
                                $meta = $statusMeta($r->status);
                                $checkInDate = $r->check_in_date ?? '-';
                                $checkInTime = $r->check_in_time ? \Illuminate\Support\Str::substr($r->check_in_time, 0, 5) : '';
                                $checkOutDate = $r->check_out_date ?? '-';
                                $checkOutTime = $r->check_out_time ? \Illuminate\Support\Str::substr($r->check_out_time, 0, 5) : '';
                                $checkIn = trim($checkInDate . ' ' . $checkInTime);
                                $checkOut = trim($checkOutDate . ' ' . $checkOutTime);
                                $searchText = strtolower(implode(' ', array_filter([
                                    $r->order_code,
                                    $r->visitor->name ?? '',
                                    $r->visitor->whatsapp_number ?? '',
                                    $r->unit->name ?? '',
                                    $r->package_name ?? '',
                                    $meta['label'],
                                    $r->status,
                                    $checkIn,
                                    $checkOut,
                                ])));
                                $detail = [
                                    'id' => $r->id,
                                    'order_code' => $r->order_code,
                                    'guest_name' => $r->visitor->name ?? '-',
                                    'guest_wa' => $r->visitor->whatsapp_number ?? '-',
                                    'unit' => $r->unit->name ?? '-',
                                    'package' => $r->package_name ?? '',
                                    'check_in' => $checkIn,
                                    'check_out' => $checkOut,
                                    'total' => 'Rp ' . number_format((float) $r->total_price, 0, ',', '.'),
                                    'status' => $r->status,
                                    'status_label' => $meta['label'],
                                    'status_class' => $meta['class'],
                                    'status_dot' => $meta['dot'],
                                ];
                            @endphp
                            <tr class="group align-top transition-colors hover:bg-emerald-50/40" data-reservation-item data-status="{{ $r->status }}" data-search="{{ e($searchText) }}">
                                <td class="px-4 py-3.5">
                                    <p class="font-mono text-xs font-bold text-gray-800">{{ $r->order_code }}</p>
                                    <p class="mt-0.5 text-[10px] text-gray-400">{{ optional($r->created_at)->translatedFormat('d M Y') }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-100 to-teal-50 text-[11px] font-extrabold text-emerald-700 ring-1 ring-emerald-100">{{ strtoupper(substr($r->visitor->name ?? '?', 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <p class="max-w-[180px] truncate font-semibold text-gray-800">{{ $r->visitor->name ?? '-' }}</p>
                                            <p class="text-[11px] text-gray-500">{{ $r->visitor->whatsapp_number ?? '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[190px] truncate text-gray-700">{{ $r->unit->name ?? '-' }}</p>
                                    @if($r->package_name)
                                        <p class="max-w-[190px] truncate text-[10px] text-gray-400">{{ $r->package_name }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <p class="text-gray-700">{{ $checkInDate }}</p>
                                    @if($checkInTime)
                                        <p class="text-[10px] font-medium text-gray-400">{{ $checkInTime }} WIB</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <p class="text-gray-700">{{ $checkOutDate }}</p>
                                    @if($checkOutTime)
                                        <p class="text-[10px] font-medium text-gray-400">{{ $checkOutTime }} WIB</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold tabular-nums text-gray-900">Rp {{ number_format((float) $r->total_price, 0, ',', '.') }}</td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center justify-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $meta['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $meta['dot'] }}"></span>{{ $meta['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                                        <button type="button" @click='openDetail(@json($detail))'
                                                class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            Detail
                                        </button>
                                        @if(in_array($r->status, ['paid', 'confirmed'], true))
                                            <button type="button" onclick="sendBarcode({{ $r->id }}, this)"
                                                    class="inline-flex items-center gap-1 whitespace-nowrap rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1.5 text-[11px] font-bold text-teal-700 transition hover:border-teal-300 hover:bg-teal-100">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                                WA
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="8" class="px-4 py-16">
                                    <div class="flex flex-col items-center gap-2 text-center">
                                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl ring-1 ring-emerald-100">📋</span>
                                        <p class="font-bold text-gray-700">Belum ada reservasi</p>
                                        <p class="text-xs text-gray-400">Reservasi baru akan muncul di sini secara otomatis.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div x-show="noResults" x-cloak class="border-t border-gray-100 py-10 text-center text-sm text-gray-400">Tidak ada reservasi yang cocok dengan pencarian atau filter.</div>
        </div>

        <div class="block md:hidden">
            <div class="space-y-3 p-3 sm:p-4" id="reservationCards">
                @forelse($reservations as $r)
                    @php
                        $meta = $statusMeta($r->status);
                        $checkInDate = $r->check_in_date ?? '-';
                        $checkInTime = $r->check_in_time ? \Illuminate\Support\Str::substr($r->check_in_time, 0, 5) : '';
                        $checkOutDate = $r->check_out_date ?? '-';
                        $checkOutTime = $r->check_out_time ? \Illuminate\Support\Str::substr($r->check_out_time, 0, 5) : '';
                        $checkIn = trim($checkInDate . ' ' . $checkInTime);
                        $checkOut = trim($checkOutDate . ' ' . $checkOutTime);
                        $searchText = strtolower(implode(' ', array_filter([
                            $r->order_code,
                            $r->visitor->name ?? '',
                            $r->visitor->whatsapp_number ?? '',
                            $r->unit->name ?? '',
                            $r->package_name ?? '',
                            $meta['label'],
                            $r->status,
                            $checkIn,
                            $checkOut,
                        ])));
                        $detail = [
                            'id' => $r->id,
                            'order_code' => $r->order_code,
                            'guest_name' => $r->visitor->name ?? '-',
                            'guest_wa' => $r->visitor->whatsapp_number ?? '-',
                            'unit' => $r->unit->name ?? '-',
                            'package' => $r->package_name ?? '',
                            'check_in' => $checkIn,
                            'check_out' => $checkOut,
                            'total' => 'Rp ' . number_format((float) $r->total_price, 0, ',', '.'),
                            'status' => $r->status,
                            'status_label' => $meta['label'],
                            'status_class' => $meta['class'],
                            'status_dot' => $meta['dot'],
                        ];
                    @endphp
                    <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition-shadow hover:shadow-md" data-reservation-item data-status="{{ $r->status }}" data-search="{{ e($searchText) }}">
                        <span class="absolute inset-y-0 left-0 w-1 {{ $meta['dot'] }}"></span>
                        <div class="space-y-3 p-4 pl-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400">Kode Booking</p>
                                    <p class="break-all font-mono text-sm font-bold text-gray-900">{{ $r->order_code }}</p>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $meta['class'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $meta['dot'] }}"></span>{{ $meta['label'] }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl bg-gray-50/70 p-2.5 ring-1 ring-gray-100">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-100 to-teal-50 text-xs font-extrabold text-emerald-700 ring-1 ring-emerald-100">{{ strtoupper(substr($r->visitor->name ?? '?', 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="break-words font-semibold text-gray-800">{{ $r->visitor->name ?? '-' }}</p>
                                    <p class="break-all text-[11px] text-gray-500">WA: {{ $r->visitor->whatsapp_number ?? '-' }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-sm">
                                <div class="col-span-2 min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Unit / Paket</p>
                                    <p class="break-words font-medium text-gray-800">{{ $r->unit->name ?? '-' }}</p>
                                    @if($r->package_name)
                                        <p class="break-words text-[11px] text-gray-400">{{ $r->package_name }}</p>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Check-in</p>
                                    <p class="text-gray-700">{{ $checkInDate }}</p>
                                    @if($checkInTime)
                                        <p class="text-[10px] text-gray-400">{{ $checkInTime }} WIB</p>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Check-out</p>
                                    <p class="text-gray-700">{{ $checkOutDate }}</p>
                                    @if($checkOutTime)
                                        <p class="text-[10px] text-gray-400">{{ $checkOutTime }} WIB</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 border-t border-gray-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Total Harga</p>
                                    <p class="text-base font-extrabold tabular-nums text-gray-900">Rp {{ number_format((float) $r->total_price, 0, ',', '.') }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click='openDetail(@json($detail))'
                                            class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-bold text-gray-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Detail
                                    </button>
                                    @if(in_array($r->status, ['paid', 'confirmed'], true))
                                        <button type="button" onclick="sendBarcode({{ $r->id }}, this)"
                                                class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-teal-200 bg-teal-50 px-3.5 py-2 text-xs font-bold text-teal-700 transition hover:border-teal-300 hover:bg-teal-100">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                            Kirim WA
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center gap-2 py-12 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl ring-1 ring-emerald-100">📋</span>
                        <p class="font-bold text-gray-700">Belum ada reservasi</p>
                        <p class="text-xs text-gray-400">Reservasi baru akan muncul di sini secara otomatis.</p>
                    </div>
                @endforelse
            </div>
            <div x-show="noResults" x-cloak class="px-4 pb-6 text-center text-sm text-gray-400">Tidak ada reservasi yang cocok dengan pencarian atau filter.</div>
        </div>

        <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/40 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-gray-500">
                Menampilkan <span class="font-bold text-gray-700">{{ $reservations->firstItem() ?? 0 }}–{{ $reservations->lastItem() ?? 0 }}</span>
                dari <span class="font-bold text-gray-700">{{ $reservations->total() }}</span> reservasi
            </p>
            <div>{{ $reservations->links() }}</div>
        </div>
    </div>

    {{-- Detail modal --}}
    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" aria-modal="true" role="dialog">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="closeDetail()"></div>
        <div x-show="detailOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
             class="relative w-full max-w-lg overflow-hidden rounded-t-2xl border border-gray-100 bg-white shadow-2xl sm:rounded-2xl">
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-emerald-950 px-5 py-4 text-white">
                <div class="pointer-events-none absolute -right-10 -top-12 h-32 w-32 rounded-full bg-lime-300/20 blur-2xl"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-100/80">Detail Reservasi</p>
                        <p class="mt-0.5 break-all font-mono text-lg font-extrabold" x-text="selected.order_code || '-'"></p>
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold"
                              :class="selected.status_class || 'bg-gray-100 text-gray-600 border-gray-200'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="selected.status_dot || 'bg-gray-400'"></span>
                            <span x-text="selected.status_label || selected.status || '-'"></span>
                        </span>
                    </div>
                    <button type="button" @click="closeDetail()" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="max-h-[65vh] space-y-3 overflow-y-auto p-5">
                <div class="flex items-center gap-3 rounded-xl bg-gray-50/70 p-3 ring-1 ring-gray-100">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-100 to-teal-50 text-sm font-extrabold text-emerald-700 ring-1 ring-emerald-100" x-text="(selected.guest_name || '?').charAt(0).toUpperCase()"></span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Nama Tamu</p>
                        <p class="break-words font-bold text-gray-800" x-text="selected.guest_name || '-'"></p>
                        <p class="break-all text-[11px] text-gray-500" x-text="selected.guest_wa || '-'"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Unit</p>
                        <p class="break-words text-sm font-semibold text-gray-800" x-text="selected.unit || '-'"></p>
                        <p class="break-words text-[11px] text-gray-400" x-show="selected.package" x-text="selected.package"></p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Total Harga</p>
                        <p class="break-words text-sm font-extrabold tabular-nums text-emerald-700" x-text="selected.total || '-'"></p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Check-in</p>
                        <p class="text-sm font-semibold text-gray-800" x-text="selected.check_in || '-'"></p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Check-out</p>
                        <p class="text-sm font-semibold text-gray-800" x-text="selected.check_out || '-'"></p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-4">
                <button type="button" @click="closeDetail()" class="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">Tutup</button>
                <template x-if="selected.status === 'paid' || selected.status === 'confirmed'">
                    <button type="button" @click="sendBarcode(selected.id, $event.currentTarget)" class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-teal-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Kirim WA
                    </button>
                </template>
            </div>
        </div>
    </div>
</div>

<div id="barcodeToast" class="hidden fixed bottom-4 right-4 z-[60] max-w-[calc(100vw-2rem)] rounded-xl bg-green-700 px-5 py-3.5 text-sm font-semibold text-white shadow-xl sm:bottom-6 sm:right-6"></div>

<script>
function reservationPage() {
    return {
        query: '',
        statusFilter: '',
        noResults: false,
        detailOpen: false,
        selected: {},

        statusMatches(status, filter) {
            if (filter === 'waiting') return status === 'pending' || status === 'waiting_verification';
            if (filter === 'confirmed') return status === 'paid' || status === 'confirmed';
            return status === filter;
        },

        filterReservations() {
            const q = (this.query || '').toLowerCase().trim();
            const items = document.querySelectorAll('[data-reservation-item]');
            let visible = 0;

            items.forEach((el) => {
                const text = (el.getAttribute('data-search') || el.innerText || '').toLowerCase();
                const status = el.getAttribute('data-status') || '';
                const matchesQuery = q === '' || text.includes(q);
                const matchesStatus = this.statusFilter === '' || this.statusMatches(status, this.statusFilter);
                const show = matchesQuery && matchesStatus;
                el.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            this.noResults = items.length > 0 && visible === 0;
        },

        setStatus(status) {
            this.statusFilter = status;
            this.filterReservations();
        },

        openDetail(data) {
            this.selected = data || {};
            this.detailOpen = true;
        },

        closeDetail() {
            this.detailOpen = false;
        },
    };
}

function showToast(message, isError = false) {
    const toast = document.getElementById('barcodeToast');
    if (!toast) return;
    toast.textContent = message;
    toast.className = 'fixed bottom-4 right-4 z-[60] max-w-[calc(100vw-2rem)] rounded-xl px-5 py-3.5 text-sm font-semibold text-white shadow-xl sm:bottom-6 sm:right-6 ' +
        (isError ? 'bg-rose-700' : 'bg-green-700');
    toast.classList.remove('hidden');
    clearTimeout(window.__barcodeToastTimer);
    window.__barcodeToastTimer = setTimeout(() => toast.classList.add('hidden'), 4000);
}

async function sendBarcode(reservationId, button) {
    if (!reservationId) return;
    const btn = button || null;
    const original = btn ? btn.innerHTML : null;
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = 'Mengirim...';
    }
    try {
        const res = await fetch('/api/admin/eticket/send/' + reservationId, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
            },
        });
        const data = await res.json();
        showToast(data.message ?? (data.success ? 'E-ticket terkirim' : 'Gagal mengirim'), !data.success);
    } catch (e) {
        showToast('Koneksi gagal. Coba lagi.', true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }
}
</script>
@endsection
