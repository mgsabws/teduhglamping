@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran — SIRESTEDUH')

@section('content')
<div class="mx-auto max-w-4xl space-y-4 px-3 py-4 sm:px-4 sm:py-6">

    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-700 via-indigo-900 to-indigo-950 px-5 py-5 text-white shadow-lg shadow-indigo-900/20 sm:px-6">
        <div class="pointer-events-none absolute -right-16 -top-24 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
        <div class="relative flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur">💳</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-white/70">Kasir Utama · verifikasi bukti transfer</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Verifikasi Pembayaran</h1>
                    <p class="mt-0.5 text-[11px] text-white/70">{{ $payments->count() }} bukti menunggu Anda — setelah diverifikasi, e-ticket otomatis ke WA tamu</p>
                </div>
            </div>
            <a href="{{ route('kasir.verifikasi.index') }}"
               class="shrink-0 rounded-xl bg-white/10 px-4 py-2 text-sm font-bold ring-1 ring-white/15 transition hover:bg-white/20">↻ Segarkan</a>
        </div>
    </section>

    @if(session('success'))
        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-700">✅ {{ session('success') }}</p>
    @endif
    @if(session('info'))
        <p class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-semibold text-sky-700">ℹ️ {{ session('info') }}</p>
    @endif

    {{-- Antrean bukti --}}
    @forelse($payments as $payment)
        @php $reservation = $payment->reservation; @endphp
        <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/60 px-4 py-2.5">
                <span class="font-mono text-xs font-extrabold tracking-wide text-indigo-800">{{ $reservation?->order_code ?? 'order' }}</span>
                <span class="text-sm font-extrabold tabular-nums text-emerald-800">Rp {{ number_format((float) ($reservation?->total_price ?? 0), 0, ',', '.') }}</span>
            </div>
            <div class="grid gap-3 px-4 py-3 sm:grid-cols-[auto_1fr_auto] sm:items-center">
                {{-- Bukti --}}
                <div>
                    @if($payment->proof_image)
                        <a href="{{ route('storage.fallback', ['path' => $payment->proof_image]) }}" target="_blank" rel="noopener" aria-label="Buka bukti transfer penuh">
                            <img src="{{ route('storage.fallback', ['path' => $payment->proof_image]) }}" alt="Bukti transfer {{ $reservation?->order_code }}" loading="lazy"
                                 class="h-24 w-20 rounded-xl object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition hover:outline-sky-400">
                        </a>
                    @else
                        <span class="flex h-24 w-20 items-center justify-center rounded-xl bg-gray-50 text-[10px] font-semibold text-gray-400 ring-1 ring-gray-100">Tanpa bukti</span>
                    @endif
                </div>

                {{-- Data tamu --}}
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-800">{{ $reservation?->visitor?->name ?? '—' }}</p>
                    <p class="text-[11px] text-gray-500">{{ $reservation?->visitor?->whatsapp_number ?? '—' }}</p>
                    <p class="mt-1 text-[11px] text-gray-500">
                        🏕️ {{ $reservation?->unit?->name ?? 'Tiket Masuk' }} · check-in {{ $reservation?->check_in_date?->translatedFormat('d M Y') ?? '—' }}
                    </p>
                    @if($reservation?->addons?->isNotEmpty())
                        <p class="mt-0.5 text-[10px] text-violet-700">
                            📦 {{ $reservation->addons->map(fn ($a) => ($a->product?->name ?? 'Produk').' ×'.$a->quantity)->implode(', ') }}
                        </p>
                    @endif
                    <p class="text-[10px] text-gray-400">Bukti diunggah {{ $payment->updated_at?->translatedFormat('d M Y H:i') }} WIB</p>
                    @if($reservation && $reservation->status !== 'waiting_verification')
                        <p class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200">Status reservasi: {{ $reservation->status }} — periksa sebelum memproses</p>
                    @endif
                </div>

                {{-- Aksi --}}
                <div class="flex flex-col gap-2 sm:w-64">
                    <form method="POST" action="{{ route('kasir.verifikasi.verify', $reservation) }}"
                          onsubmit="return confirm('Verifikasi pembayaran {{ $reservation?->order_code }} Rp {{ number_format((float) ($reservation?->total_price ?? 0), 0, ',', '.') }}? E-ticket akan dikirim ke WA tamu.');">
                        @csrf @method('PUT')
                        <button type="submit" class="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-bold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 active:scale-[0.98]">✅ Verifikasi & Kirim E-ticket</button>
                    </form>
                    <form method="POST" action="{{ route('kasir.verifikasi.reject', $reservation) }}" class="flex gap-2"
                          onsubmit="return confirm('Tolak & batalkan {{ $reservation?->order_code }}? Tamu akan diberi tahu via WhatsApp dengan alasan ini.');">
                        @csrf @method('PUT')
                        <input type="text" name="reason" maxlength="255" placeholder="Alasan tolak (wajib)"
                               class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2 text-xs outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
                        <button type="submit"
                                class="shrink-0 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-100 active:scale-[0.98]">❌ Tolak</button>
                    </form>
                    @error('reason') <p class="text-[10px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>
    @empty
        <section class="rounded-2xl border border-gray-200/80 bg-white px-4 py-12 text-center shadow-sm">
            <p class="text-3xl">🎉</p>
            <p class="mt-2 text-sm font-bold text-gray-600">Tidak ada bukti menunggu verifikasi</p>
            <p class="mt-1 text-[11px] text-gray-400">Semua pembayaran terverifikasi — kerja bagus. Notifikasi bel di navbar akan berbunyi saat ada bukti baru.</p>
        </section>
    @endforelse

    <p class="pb-2 text-center text-[10px] text-gray-400">
        Semua verifikasi tercatat di Log Aktivitas (channel kasir_web) · penolakan membatalkan reservasi & memberi tahu tamu via WhatsApp · admin dapat audit kapan saja
    </p>
</div>
@endsection