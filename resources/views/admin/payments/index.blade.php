@extends('layouts.admin')
@section('page-title', 'Verifikasi Pembayaran')

@section('content')
<div data-scroll-reveal class="card-hover-lift bg-white rounded-xl shadow p-5">
    <h2 class="flex items-center gap-2 mb-5">
        <span class="flex h-8 w-8 shrink-0 rounded-xl bg-emerald-100"><svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg></span>
        <span>Pembayaran Menunggu Verifikasi</span>
    </h2>

    <p class="text-xs text-gray-500 mb-4">Tindak lanjut pembayaran status <span class="font-medium">pending</span> atau <span class="font-medium">waiting_verification</span>.</p>

    <div tabindex="0" role="region" aria-label="Tabel pembayaran menunggu verifikasi" class="overflow-x-auto">
        <table class="rtable w-full text-sm min-w-[760px]">
            <thead>
                <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500 bg-gray-50">
                    <th class="pb-3 pr-4">Kode Order</th>
                    <th class="pb-3 pr-4">Tamu</th>
                    <th class="pb-3 pr-4">Metode / Ref</th>
                    <th class="pb-3 pr-4">Total</th>
                    <th class="pb-3 pr-4">Bukti</th>
                    <th class="pb-3 pr-4">Status</th>
                    <th class="pb-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $index => $payment)
                @php
                    $pStatus = $payment->status;
                    $statusConfig = match($pStatus) {
                        'verified' => ['label' => 'Terverifikasi', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500'],
                        'pending' => ['label' => 'Menunggu', 'class' => 'bg-amber-100 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
                        'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
                        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'bg-gray-200 text-gray-700 border-gray-300', 'dot' => 'bg-gray-400'],
                        'failed' => ['label' => 'Gagal', 'class' => 'bg-rose-100 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500'],
                        'rejected' => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500'],
                        default => ['label' => ucwords(str_replace('_', ' ', $pStatus)), 'class' => 'bg-gray-100 text-gray-700 border-gray-200', 'dot' => 'bg-gray-400'],
                    };
                    $methodLabel = ($payment->method ?? 'manual_transfer') === 'gateway' ? 'Instan ('.($payment->provider ?? 'gateway').')' : 'Transfer Manual';
                    $rowClass = $index % 2 === 0 ? 'odd:bg-gray-50' : '';
                @endphp

                <tr class="transition-colors hover:bg-emerald-50/50 @php echo $rowClass; @endphp">
                    <td data-label="Kode Order" class="py-3 pr-4 font-mono font-semibold text-xs">
                        {{ $payment->reservation->order_code ?? '-' }}
                        <div class="text-[10px] text-gray-400 mt-0.5">{{ $payment->created_at?->format('d M Y H:i') }}</div>
                    </td>
                    <td data-label="Tamu" class="py-3 pr-4">
                        <div class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded-full bg-emerald-300"></span>
                            <span class="font-medium truncate">{{ $payment->reservation->visitor->name ?? '-' }}</span>
                        </div>
                        <p class="mt-1 text-[10px] text-gray-400">{{ $payment->reservation->visitor->whatsapp_number ?? '' }}</p>
                    </td>
                    <td data-label="Metode / Ref" class="py-3 pr-4 text-xs text-gray-600">
                        <div class="flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full {{ $payment->method ?? '' === 'gateway' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                            <span class="font-medium">{{ $methodLabel }}</span>
                        </div>
                        @if($payment->payment_type)<div class="mt-0.5 text-[10px] text-gray-400">Tipe: {{ $payment->payment_type }}</div>@endif
                        @if($payment->provider_order_id)<div class="mt-0.5 text-[10px] text-gray-400 break-all">Ref: {{ $payment->provider_order_id }}</div>@endif
                    </td>
                    <td data-label="Total" class="py-3 pr-4 font-semibold">
                        Rp {{ number_format($payment->reservation->total_price ?? 0, 0, ',', '.') }}
                    </td>
                    <td data-label="Bukti" class="py-3 pr-4">
                        @if($payment->proof_image)
                            <a href="{{ route('admin.proofs.show', $payment->reservation) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 text-emerald-600 hover:text-emerald-800 text-xs font-semibold transition group">
                                <svg class="h-4 w-4 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                Lihat Bukti
                            </a>
                        @elseif(($payment->method ?? '') === 'gateway')
                            <span class="inline-flex items-center gap-1.5 text-gray-500 text-xs">
                                <svg class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Gateway (otomatis)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-gray-400 text-xs">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Belum ada bukti
                            </span>
                        @endif
                    </td>
                    <td data-label="Status" class="py-3 pr-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $statusConfig['class'] }}">
                            <span class="dot h-1.5 w-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                            {{ $statusConfig['label'] }}
                        </span>
                    </td>
                    <td data-label="Aksi" class="py-3">
                        <div class="flex items-center gap-2">
                            @if(in_array($pStatus, ['pending','waiting_verification']))
                            <form method="POST" action="{{ route('admin.payments.verify', $payment->reservation_id) }}" class="inline" @submit.prevent="confirm('Verifikasi pembayaran ini?') && $event.target.submit()">
                                @csrf @method('PUT')
                                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600/10 text-emerald-700 hover:bg-emerald-600 hover:text-white text-xs font-bold transition-all duration-150 border border-emerald-200 hover:border-emerald-600">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Verifikasi
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.payments.reject', $payment->reservation_id) }}" class="inline" @submit.prevent="confirm('Tolak pembayaran ini? Reservasi akan dibatalkan.') && $event.target.submit()">
                                @csrf @method('PUT')
                                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600/10 text-rose-700 hover:bg-rose-600 hover:text-white text-xs font-bold transition-all duration-150 border border-rose-200 hover:border-rose-600">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Tolak
                                </button>
                            </form>
                            @elseif(in_array($pStatus, ['expired','failed']))
                                <span class="inline-flex items-center gap-1.5 text-gray-500 text-xs">
                                    <svg class="h-3.5 w-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    Gagal/kedaluwarsa
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-12 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <div class="flex h-16 w-16 items-center justify-center rounded-xl bg-gray-100">
                                <svg class="h-8 w-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-700">Tidak ada pembayaran menunggu</p>
                                <p class="mt-1 text-sm text-gray-500">Semua pembayaran sudah diproses atau tidak ada yang perlu ditindaklanjuti.</p>
                            </div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex items-center justify-between gap-3 border-t border-gray-100 pt-4">
        <a href="{{ route('admin.verification') }}"
           class="inline-flex items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-900 transition group">
            <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
            Lihat Semua Verifikasi
        </a>
        <div class="text-xs text-gray-500">
            Total: <span class="font-bold text-gray-700">{{ $payments->total() }}</span> pembayaran
        </div>
    </div>
</div>
@endsection
