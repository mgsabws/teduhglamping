@extends('layouts.app')

@section('title', $product->name.' — SIRESTEDUH')

@section('content')
@php
    $waRaw = (string) config('services.payment.whatsapp', '');
    $waIntl = '62'.ltrim(preg_replace('/\D/', '', $waRaw), '0');
    $cover = $product->images->first();
@endphp

<div class="mx-auto max-w-3xl px-4 py-8">

    <a href="{{ url('/') }}"
       class="mb-4 inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-600 transition hover:border-emerald-300 hover:text-emerald-700">
        ← Beranda
    </a>

    <article class="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
        {{-- Foto produk --}}
        @if($cover)
            <img src="{{ $cover->url() }}" alt="{{ $product->name }}"
                 class="h-64 w-full object-cover sm:h-80" loading="eager">
        @else
            <div class="flex h-48 w-full items-center justify-center bg-emerald-50 text-6xl sm:h-64">🛍️</div>
        @endif

        <div class="p-6 sm:p-8">
            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                {{ $categoryLabel }}
            </span>

            <h1 class="mt-3 font-display text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ $product->name }}</h1>

            <p class="mt-2 text-2xl font-extrabold tabular-nums text-emerald-700 sm:text-3xl">
                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
            </p>

            {{-- Ketersediaan --}}
            @if((int) $product->stock > 0)
                <p class="mt-3 inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Stok tersedia: {{ (int) $product->stock }}
                </p>
            @else
                <p class="mt-3 inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700">
                    <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                    Stok habis — silakan tanyakan via WhatsApp
                </p>
            @endif

            @if($product->barcode)
                <p class="mt-3 text-[11px] text-gray-400">Kode kasir (POS): <span class="font-mono font-semibold text-gray-500">{{ $product->barcode }}</span></p>
            @endif

            {{-- CTA beli via WhatsApp --}}
            <a href="https://wa.me/{{ $waIntl }}?text={{ rawurlencode('Halo BUMDes Wisata Teduh, saya ingin membeli: '.$product->name) }}"
               target="_blank" rel="noopener"
               class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-3.5 text-sm font-bold text-white shadow-md shadow-emerald-700/20 transition-all duration-200 hover:-translate-y-0.5 hover:bg-emerald-800 active:scale-[0.98] sm:w-auto">
                💬 Beli / Tanya via WhatsApp
            </a>

            <p class="mt-4 text-xs leading-relaxed text-gray-500">
                Produk BUMDes Wisata Teduh — tersedia di lokasi (Sumberwringin, Bondowoso) atau pesan via WhatsApp.
                Tunjukkan QR label ini saat kunjungan, atau sebutkan nama produk di kasir.
            </p>
        </div>
    </article>

    <p class="mt-6 text-center text-[11px] text-gray-400">
        SIRESTEDUH · Sistem reservasi &amp; toko BUMDes Wisata Teduh
    </p>
</div>
@endsection