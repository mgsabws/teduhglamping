@extends('layouts.admin')
@section('page-title', 'Kalender Okupansi')

@section('content')
@php
    $monthLabel = $month->translatedFormat('F Y');
@endphp

<div class="space-y-4 sm:space-y-5">

    {{-- Hero + navigasi bulan --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6" style="--scroll-reveal-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="pointer-events-none absolute -right-20 -top-28 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14"><x-icon name="calendar" class="w-6 h-6 sm:w-7 sm:h-7" /></span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200">Manajemen Unit</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Kalender Okupansi</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">Rata-rata okupansi {{ $monthLabel }}: <b class="text-lime-200">{{ $averageOccupancy }}%</b> — malam terisi (hari check-out bebas; tenda same-day/6 jam terhitung di tanggalnya).</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.occupancy', ['month' => $previousMonth]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 backdrop-blur transition hover:bg-white/20" aria-label="Bulan sebelumnya">&lsaquo;</a>
                <span class="rounded-xl bg-white/10 px-4 py-2 text-sm font-extrabold ring-1 ring-white/15 backdrop-blur">{{ $monthLabel }}</span>
                <a href="{{ route('admin.occupancy', ['month' => $nextMonth]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 backdrop-blur transition hover:bg-white/20" aria-label="Bulan berikutnya">&rsaquo;</a>
            </div>
        </div>
    </section>

    {{-- Legenda --}}
    <div data-scroll-reveal class="flex flex-wrap items-center gap-3 rounded-xl border border-gray-200/80 bg-white px-4 py-3 text-[11px] font-semibold text-gray-600 shadow-sm" style="--scroll-reveal-delay: 60ms;">
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-100 ring-1 ring-emerald-200"></span> Tersedia</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-100 ring-1 ring-amber-300"></span> Sebagian terisi</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-rose-200 ring-1 ring-rose-300"></span> Penuh</span>
        <span class="ml-auto text-[10px] font-normal text-gray-400">Angka = jumlah reservasi aktif per malam</span>
    </div>

    {{-- Grid okupansi --}}
    <div data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 100ms;">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50/90 backdrop-blur">
                    <tr class="border-b border-gray-100 text-gray-500">
                        <th class="sticky left-0 z-[1] bg-gray-50 px-3 py-2.5 text-left font-semibold">Unit</th>
                        @for($day = 1; $day <= $daysInMonth; $day++)
                            <th class="px-1 py-2.5 text-center font-semibold {{ $month->copy()->day($day)->isWeekend() ? 'text-emerald-700' : '' }}">{{ $day }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($units as $unit)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="sticky left-0 z-[1] bg-white px-3 py-2 font-semibold text-gray-800 whitespace-nowrap">
                                {{ $unit->name }}
                                <span class="ml-1 rounded-full bg-gray-100 px-1.5 py-0.5 text-[9px] font-bold text-gray-500">×{{ $unit->stock }}</span>
                            </td>
                            @for($day = 1; $day <= $daysInMonth; $day++)
                                @php
                                    $count = $occupancy[$unit->id][$day] ?? 0;
                                    $ratio = $unit->stock > 0 ? $count / $unit->stock : ($count > 0 ? 1 : 0);
                                    $cell = match (true) {
                                        $count === 0 => 'bg-emerald-50 text-emerald-300 ring-emerald-100',
                                        $ratio < 1 => 'bg-amber-100 text-amber-700 ring-amber-300',
                                        default => 'bg-rose-200 text-rose-800 ring-rose-300',
                                    };
                                @endphp
                                <td class="px-0.5 py-1.5 text-center">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-md font-bold tabular-nums ring-1 {{ $cell }}"
                                          title="{{ $unit->name }} — tanggal {{ $day }} {{ $monthLabel }}: {{ $count }} reservasi dari kapasitas {{ $unit->stock }}">{{ $count > 0 ? $count : '' }}</span>
                                </td>
                            @endfor
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $daysInMonth + 1 }}" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada unit tenda/aula.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
    {{-- ===== Blokir Tanggal (acara desa / maintenance / libur) ===== --}}
    <section data-scroll-reveal class="mt-4 overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm sm:mt-5">
        <div class="border-b border-gray-100 px-4 py-3">
            <h2 class="text-sm font-bold text-gray-800">🚫 Blokir Tanggal</h2>
            <p class="text-[10px] text-gray-400">Unit terblokir tidak bisa dipesan BARU pada malam-malamnya — reservasi yang sudah ada tetap sah (check-in tidak terpengaruh)</p>
        </div>

        <form method="POST" action="{{ route('admin.unit-blocks.store') }}" class="grid gap-2.5 px-4 py-4 sm:grid-cols-2 lg:grid-cols-5">
            @csrf
            <div class="lg:col-span-2">
                <label class="text-xs font-semibold text-gray-500" for="block-unit">Unit *</label>
                <select id="block-unit" name="unit_id" required
                        class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
                    @foreach($blockableUnits as $bu)
                        <option value="{{ $bu->id }}">{{ $bu->name }} — {{ $bu->type }} (stok {{ $bu->stock }})</option>
                    @endforeach
                </select>
                @error('unit_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="block-date">Mulai *</label>
                <input id="block-date" type="date" name="date" required min="{{ now('Asia/Jakarta')->toDateString() }}" value="{{ now('Asia/Jakarta')->toDateString() }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30 [color-scheme:light]">
                @error('date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="block-date-to">Sampai <span class="font-normal text-gray-400">(opsional)</span></label>
                <input id="block-date-to" type="date" name="date_to" min="{{ now('Asia/Jakarta')->toDateString() }}"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30 [color-scheme:light]">
                @error('date_to')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-xs font-semibold text-gray-500" for="block-reason">Alasan</label>
                <input id="block-reason" type="text" name="reason" maxlength="255" placeholder="mis. acara desa / maintenance"
                       class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-rose-400 focus:bg-white focus:ring-2 focus:ring-rose-400/30">
            </div>
            <div class="sm:col-span-2 lg:col-span-5">
                <button type="submit" class="w-full rounded-xl bg-rose-700 py-2.5 text-sm font-bold text-white transition hover:bg-rose-800 active:scale-[0.98] sm:w-auto sm:px-6">🚫 Blokir Tanggal</button>
            </div>
        </form>

        <div class="border-t border-gray-100 px-4 py-3">
            <p class="mb-2 text-xs font-bold text-gray-500">Blokir aktif (hari ini ke depan)</p>
            @forelse($blocks as $block)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-50 py-2 last:border-0">
                    <div class="min-w-0 text-xs">
                        <span class="font-bold text-gray-800">{{ $block->unit?->name ?? 'Unit #'.$block->unit_id }}</span>
                        <span class="text-gray-500">· {{ $block->date->translatedFormat('d M Y') }}{{ $block->date_to ? ' – '.$block->date_to->translatedFormat('d M Y') : '' }}</span>
                        @if($block->reason)
                            <span class="text-gray-400">· {{ $block->reason }}</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.unit-blocks.destroy', $block) }}"
                          onsubmit="return confirm('Batalkan blokir {{ $block->unit?->name ?? '' }} {{ $block->date->format('d/m/Y') }}? Unit kembali bisa dipesan.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100">Batalkan</button>
                    </form>
                </div>
            @empty
                <p class="py-2 text-center text-[11px] text-gray-400">Tidak ada blokir aktif — semua unit bisa dipesan.</p>
            @endforelse
        </div>
    </section>
@endsection