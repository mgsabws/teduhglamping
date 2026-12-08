@extends('layouts.app')

@section('title', 'Pengeluaran Kasir — SIRESTEDUH')

@section('content')
@php
    $monthLabel = \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');
    $catIcons = [
        'belanja' => '🛒', 'operasional' => '⚙️', 'maintenance' => '🔧',
        'honor' => '🤝', 'kegiatan' => '🎉', 'lainnya' => '📦',
    ];
@endphp

<div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-4 sm:py-6">

    {{-- Hero + navigasi bulan --}}
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $foodMode ? 'from-amber-600 via-orange-800 to-amber-950' : 'from-emerald-700 via-emerald-900 to-emerald-950' }} px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6">
        <div class="pointer-events-none absolute -right-16 -top-24 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur">🧾</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-white/70">Belanja {{ $foodMode ? 'Kasir Makanan' : 'Kasir' }} · dicatat sendiri, admin memantau</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Pengeluaran {{ $monthLabel }}</h1>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('kasir.pengeluaran.index', ['month' => $previousMonth]) }}"
                   class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20" aria-label="Bulan sebelumnya">&lsaquo;</a>
                <form method="GET" action="{{ route('kasir.pengeluaran.index') }}" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ $month }}"
                           class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm text-white outline-none backdrop-blur [color-scheme:dark]">
                    <button type="submit" class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-emerald-900 transition hover:bg-emerald-50 active:scale-[0.98]">Tampilkan</button>
                </form>
                <a href="{{ route('kasir.pengeluaran.index', ['month' => $nextMonth]) }}"
                   class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 transition hover:bg-white/20" aria-label="Bulan berikutnya">&rsaquo;</a>
            </div>
        </div>
    </section>

    {{-- Ringkasan milik sendiri --}}
    <section class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 shadow-sm">
            <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-600">Total Belanja Saya</p>
            <p class="mt-1 text-lg font-extrabold tabular-nums text-emerald-900">Rp {{ number_format($total, 0, ',', '.') }}</p>
            <p class="text-[10px] text-emerald-600/70">{{ $expenses->count() }} entri bulan ini</p>
        </div>
        @foreach(array_slice($byCategory, 0, 3, true) as $cat => $catTotal)
            <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-sm">
                <p class="truncate text-[10px] font-semibold uppercase tracking-wide text-gray-500">{{ $catIcons[$cat] ?? '📦' }} {{ $categories[$cat] ?? $cat }}</p>
                <p class="mt-1 text-lg font-extrabold tabular-nums text-gray-800">Rp {{ number_format($catTotal, 0, ',', '.') }}</p>
            </div>
        @endforeach
    </section>

    {{-- Form catat pengeluaran --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3 sm:px-5">
            <h2 class="text-sm font-bold text-gray-800">➕ Catat Pengeluaran</h2>
            <p class="text-[10px] text-gray-400">Belanja bahan/operasional — <span class="font-semibold text-rose-500">sertakan foto nota jika ada</span> (basis pertanggungjawaban LPJ)</p>
        </div>
        @if(session('success'))
            <p class="border-b border-emerald-100 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-700 sm:px-5">✅ {{ session('success') }}</p>
        @endif
        <form method="POST" action="{{ route('kasir.pengeluaran.store') }}" enctype="multipart/form-data" class="grid gap-3 px-4 py-4 sm:grid-cols-2 sm:px-5 lg:grid-cols-4">
            @csrf
            <div>
                <label class="text-xs font-semibold text-gray-500" for="k-date">Tanggal *</label>
                <input id="k-date" type="date" name="date" required value="{{ old('date', $today) }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30 [color-scheme:light]">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="k-category">Kategori *</label>
                <select id="k-category" name="category" required
                        class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category') === $key)>{{ $catIcons[$key] ?? '' }} {{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="k-amount">Nominal (Rp) *</label>
                <input id="k-amount" type="number" name="amount" min="1" step="1000" required placeholder="mis. 50000"
                       value="{{ old('amount') }}" inputmode="numeric"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="k-note">Catatan</label>
                <input id="k-note" type="text" name="note" maxlength="255" placeholder="mis. gula kopi pasar pagi"
                       value="{{ old('note') }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="text-xs font-semibold text-gray-500" for="k-receipt">📷 Foto Nota <span class="font-normal text-gray-400">— wajib diisi jika ada nota (jpeg/png/webp, maks 5 MB)</span></label>
                <input id="k-receipt" type="file" name="receipt" accept="image/jpeg,image/png,image/jpg,image/webp" capture="environment"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2 text-sm text-gray-600 outline-none transition file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-700 hover:file:bg-emerald-200 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                @error('receipt') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <button type="submit" class="w-full rounded-xl bg-emerald-700 py-3 text-sm font-bold text-white shadow-sm shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.98] sm:w-auto sm:px-8">💸 Simpan Pengeluaran</button>
            </div>
            @error('date') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-4">{{ $message }}</p> @enderror
            @error('category') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-4">{{ $message }}</p> @enderror
            @error('amount') <p class="text-xs text-rose-600 sm:col-span-2 lg:col-span-4">{{ $message }}</p> @enderror
        </form>
    </section>

    {{-- Daftar pengeluaran sendiri --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3 sm:px-5">
            <h2 class="text-sm font-bold text-gray-800">Belanja Saya — {{ $monthLabel }}</h2>
            <p class="text-[10px] text-gray-400">Hanya milik Anda — admin melihat semua kasir di menu Keuangan (monitoring)</p>
        </div>

        {{-- Mobile: kartu --}}
        <div class="divide-y divide-gray-100 md:hidden">
            @forelse($expenses as $expense)
                @php $receipt = $expense->images->first(); @endphp
                <div class="flex items-center gap-3 px-4 py-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg ring-1 ring-emerald-100">{{ $catIcons[$expense->category] ?? '📦' }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-gray-800">{{ $categories[$expense->category] ?? $expense->category }}</p>
                        <p class="text-[10px] text-gray-400">{{ $expense->date?->translatedFormat('d M Y') }}{{ $expense->note ? ' · ' . $expense->note : '' }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if($receipt)
                            <a href="{{ $receipt->url() }}" target="_blank" rel="noopener" aria-label="Buka foto nota">
                                <img src="{{ $receipt->url() }}" alt="Nota pengeluaran" loading="lazy"
                                     class="h-9 w-9 rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                            </a>
                        @endif
                        <span class="text-sm font-extrabold tabular-nums text-emerald-800">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-2xl">🗒️</p>
                    <p class="mt-2 text-sm font-semibold text-gray-500">Belum ada pengeluaran bulan ini</p>
                    <p class="mt-1 text-[11px] text-gray-400">Catat belanja pertama di form atas — sertakan foto nota agar LPJ rapi.</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/90">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3">Nota</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($expenses as $expense)
                        @php $receipt = $expense->images->first(); @endphp
                        <tr class="transition-colors hover:bg-emerald-50/40">
                            <td class="px-4 py-3 tabular-nums text-gray-700">{{ $expense->date?->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                                    {{ $catIcons[$expense->category] ?? '📦' }} {{ $categories[$expense->category] ?? $expense->category }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-emerald-800">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                            <td class="max-w-[220px] truncate px-4 py-3 text-xs text-gray-500" title="{{ $expense->note }}">{{ $expense->note ?: '—' }}</td>
                            <td class="px-4 py-3">
                                @if($receipt)
                                    <a href="{{ $receipt->url() }}" target="_blank" rel="noopener" aria-label="Buka foto nota">
                                        <img src="{{ $receipt->url() }}" alt="Nota pengeluaran" loading="lazy"
                                             class="h-9 w-9 rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition hover:outline-emerald-400">
                                    </a>
                                @else
                                    <span class="text-xs text-gray-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada pengeluaran tercatat pada {{ $monthLabel }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="pb-2 text-center text-[10px] text-gray-400">
        Koreksi/hapus pengeluaran oleh admin · semua entri tercatat di Log Aktivitas · neto &amp; rekap LPJ di halaman Keuangan admin
    </p>
</div>
@endsection