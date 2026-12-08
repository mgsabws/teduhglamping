@extends('layouts.admin')
@section('page-title', 'Voucher Promo')

@section('content')
@php
    $today = \Illuminate\Support\Carbon::parse($today);
@endphp

<div class="space-y-4 sm:space-y-5">

    {{-- Hero --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-700 via-purple-900 to-violet-950 px-5 py-5 text-white shadow-lg shadow-violet-900/20 sm:px-6 sm:py-6" style="--scroll-reveal-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="relative flex min-w-0 items-center gap-3.5">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-violet-300/30 backdrop-blur">🎟️</span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold text-violet-200">Promo Reservasi Online</p>
                <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Voucher Promo</h1>
                <p class="mt-0.5 text-xs text-violet-100/80">Kode diskon untuk checkout web — diskon dihitung server, tamu cukup ketik kode</p>
            </div>
        </div>
    </section>

    {{-- Form buat / edit voucher --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">{{ $editing ? '✏️ Edit Voucher '.$editing->code : '➕ Buat Voucher Baru' }}</h2>
            <p class="text-[10px] text-gray-400">Kode huruf/angka (mis. TEDUH10) · masa aktif · minimum transaksi · limit kuota</p>
        </div>
        <form method="POST" action="{{ $editing ? route('admin.vouchers.update', $editing) : route('admin.vouchers.store') }}" class="grid gap-3 px-4 py-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            @if($editing) @method('PUT') @endif
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-code">Kode {{ $editing ? '' : '<span class="font-normal text-gray-400">— kosongkan = generate otomatis</span>' }}</label>
                <div class="mt-1 flex gap-2">
                    <input id="v-code" type="text" name="code" maxlength="20"
                           placeholder="{{ $editing ? $editing->code : 'kosong = kode otomatis' }}"
                           value="{{ old('code', $editing?->code) }}"
                           class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm font-bold uppercase tracking-wide outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30">
                    @unless($editing)
                        <button type="button" onclick="document.getElementById('v-code').value = window.genVoucherCode()"
                                class="shrink-0 rounded-xl border border-violet-200 bg-violet-50 px-3 py-2 text-sm font-bold text-violet-700 transition hover:bg-violet-100"
                                title="Isi kode acak (bisa diganti manual / dibiarkan kosong untuk generate server)">🎲</button>
                    @endunless
                </div>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-type">Tipe Diskon *</label>
                <select id="v-type" name="type" required
                        class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30">
                    <option value="flat" @selected(old('type', $editing?->type) === 'flat')">Nominal flat (Rp)</option>
                    <option value="percent" @selected(old('type', $editing?->type) === 'percent')">Persen (%)</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-value">Nilai Diskon * <span class="font-normal text-gray-400">(Rp / %)</span></label>
                <input id="v-value" type="number" name="value" min="1" step="1" required placeholder="mis. 10000 atau 10"
                       value="{{ old('value', $editing ? (float) $editing->value : '') }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-max">Maks Diskon <span class="font-normal text-gray-400">(khusus persen)</span></label>
                <input id="v-max" type="number" name="max_discount" min="0" step="1000" placeholder="kosong = tanpa cap"
                       value="{{ old('max_discount', $editing?->max_discount !== null ? (float) $editing->max_discount : '') }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-min">Minimum Transaksi <span class="font-normal text-gray-400">(Rp)</span></label>
                <input id="v-min" type="number" name="min_purchase" min="0" step="1000" placeholder="kosong = tanpa minimum"
                       value="{{ old('min_purchase', $editing?->min_purchase !== null ? (float) $editing->min_purchase : '') }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-start">Mulai Berlaku *</label>
                <input id="v-start" type="date" name="starts_at" required value="{{ old('starts_at', $editing?->starts_at?->toDateString() ?? $today->toDateString()) }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30 [color-scheme:light]">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-end">Sampai Berlaku *</label>
                <input id="v-end" type="date" name="ends_at" required value="{{ old('ends_at', $editing?->ends_at?->toDateString()) }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30 [color-scheme:light]">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="v-limit">Limit Pemakaian</label>
                <input id="v-limit" type="number" name="usage_limit" min="1" placeholder="kosong = tanpa batas"
                       value="{{ old('usage_limit', $editing?->usage_limit) }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-400/30">
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="w-full rounded-xl {{ $editing ? 'bg-amber-600 hover:bg-amber-700' : 'bg-violet-700 hover:bg-violet-800' }} py-2.5 text-sm font-bold text-white transition sm:w-auto sm:px-6">
                    {{ $editing ? 'Simpan Perubahan' : '🎟️ Buat Voucher' }}
                </button>
                @if($editing)
                    <a href="{{ route('admin.vouchers.index') }}"
                       class="shrink-0 rounded-xl border border-gray-200 px-3 py-2.5 text-sm font-bold text-gray-500 transition hover:bg-gray-50">Batal</a>
                @endif
            </div>
            @error('code') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-4">{{ $message }}</p> @enderror
            @error('value') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-4">{{ $message }}</p> @enderror
            @error('ends_at') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-4">{{ $message }}</p> @enderror
        </form>
    </section>

    {{-- Daftar voucher --}}
    <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">Daftar Voucher</h2>
            <p class="text-[10px] text-gray-400">Pemakaian tercatat per reservasi — voucher kedaluwarsa otomatis ditolak checkout</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Diskon</th>
                        <th class="px-4 py-3">Min. Transaksi</th>
                        <th class="px-4 py-3">Masa Aktif</th>
                        <th class="px-4 py-3">Pemakaian</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($vouchers as $voucher)
                        @php
                            $expired = $voucher->ends_at?->lt($today);
                            $notStarted = $voucher->starts_at?->gt($today);
                        @endphp
                        <tr class="hover:bg-violet-50/40 transition-colors">
                            <td class="px-4 py-3">
                                <span class="rounded-lg bg-violet-100 px-2.5 py-1 font-mono text-xs font-extrabold tracking-wide text-violet-800 ring-1 ring-violet-200">{{ $voucher->code }}</span>
                                <p class="mt-1 text-[10px] text-gray-400">dibuat {{ $voucher->created_at?->translatedFormat('d M Y') }}</p>
                            </td>
                            <td class="px-4 py-3 font-bold text-violet-700">{{ $voucher->summaryLabel() }}</td>
                            <td class="px-4 py-3 tabular-nums text-gray-600">{{ $voucher->min_purchase !== null ? 'Rp '.number_format((float) $voucher->min_purchase, 0, ',', '.') : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                {{ $voucher->starts_at?->translatedFormat('d M Y') }} – {{ $voucher->ends_at?->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3 tabular-nums text-gray-600">
                                <span class="font-bold {{ $voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit ? 'text-rose-600' : 'text-gray-800' }}">{{ $voucher->used_count }}</span>
                                / {{ $voucher->usage_limit ?? '∞' }}
                                @if($voucher->reservations_count > 0)
                                    <span class="block text-[10px] text-gray-400">{{ $voucher->reservations_count }} reservasi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if(! $voucher->is_active)
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-200">NONAKTIF</span>
                                @elseif($expired)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200">KEDALUWARSA</span>
                                @elseif($notStarted)
                                    <span class="rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-bold text-sky-700 ring-1 ring-sky-200">BELUM MULAI</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">AKTIF</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.vouchers.index', ['edit' => $voucher->id]) }}"
                                       class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700">Edit</a>
                                    <form method="POST" action="{{ route('admin.vouchers.status', $voucher) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg border px-2.5 py-1.5 text-[11px] font-bold transition {{ $voucher->is_active ? 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $voucher->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}"
                                          onsubmit="return confirm('Hapus voucher {{ $voucher->code }}? Reservasi yang sudah memakai tetap menyimpan jejak diskon.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada voucher — buat promo pertama di form atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="pb-2 text-center text-[10px] text-gray-400">
        Voucher hanya untuk reservasi online (checkout web) · diskon tidak berlaku di POS kasir · semua perubahan tercatat di Log Aktivitas
    </p>
</div>

<script>
    // Kandidat kode otomatis (preview di form) — server tetap generate &
    // menjamin unik bila field dikosongkan.
    window.genVoucherCode = function () {
        const ab = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        let c = '';
        for (let i = 0; i < 8; i++) {
            c += ab[Math.floor(Math.random() * ab.length)];
        }
        return c;
    };
</script>
@endsection