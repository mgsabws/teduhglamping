@extends('layouts.admin')
@section('page-title', 'Data Tamu')

@section('content')
<div class="space-y-4 sm:space-y-5">

    {{-- Hero --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-700 via-emerald-900 to-emerald-950 px-5 py-5 text-white shadow-lg shadow-emerald-900/20 sm:px-6 sm:py-6" style="--scroll-reveal-delay: 0ms;">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="pointer-events-none absolute -right-20 -top-28 h-64 w-64 rounded-full bg-lime-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-lime-300/60 to-transparent"></div>

        <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-lime-300/30 backdrop-blur sm:h-14 sm:w-14"><x-icon name="users" class="w-6 h-6 sm:w-7 sm:h-7" /></span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-lime-200">Manajemen Tamu</p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Profil &amp; Riwayat Tamu</h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-emerald-100/80 sm:text-sm">Jumlah booking, total pengeluaran, dan kunjungan terakhir tiap tamu.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-stretch gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Total Tamu</span>
                        <span class="block text-sm font-extrabold tabular-nums">{{ number_format((int) ($totals->visitor_count ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15 backdrop-blur">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/70">Total Booking</span>
                        <span class="block text-sm font-extrabold tabular-nums">{{ number_format((int) ($totals->booking_count ?? 0)) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-lime-400/15 px-3 py-2 ring-1 ring-lime-300/30 backdrop-blur">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-lime-100/80">Tamu Langganan</span>
                        <span class="block text-sm font-extrabold tabular-nums text-lime-100">{{ number_format($repeatVisitorCount) }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-emerald-400/15 px-3 py-2 ring-1 ring-emerald-300/30 backdrop-blur">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-emerald-100/80">Total Pengeluaran</span>
                        <span class="block text-sm font-extrabold tabular-nums text-emerald-100">Rp {{ number_format((float) ($totals->spending ?? 0), 0, ',', '.') }}</span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-2 rounded-xl bg-teal-400/15 px-3 py-2 ring-1 ring-teal-300/30 backdrop-blur" title="Tiket walk-in gerbang — jual petugas check-in/kasir, otomatis check-in, tanpa nama/HP">
                    <span class="leading-tight">
                        <span class="block text-[9px] font-bold text-teal-100/80">Tiket Walk-in</span>
                        <span class="block text-sm font-extrabold tabular-nums text-teal-100">{{ number_format((int) ($totals->walkin_ticket_count ?? 0)) }}</span>
                        <span class="block text-[8px] text-teal-100/60">+{{ number_format((int) ($totals->walkin_ticket_today ?? 0)) }} hari ini · otomatis check-in</span>
                    </span>
                </span>
            </div>
        </div>
    </section>

    {{-- Tabel tamu --}}
    <div data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm" style="--scroll-reveal-delay: 80ms;">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Daftar Tamu</h2>
                <p class="text-[10px] text-gray-400">Diurutkan dari nama A–Z</p>
            </div>
            <span class="rounded-full bg-gray-50 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-100">{{ number_format($visitors->total()) }} tamu</span>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel tamu" class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-gray-50/90 backdrop-blur">
                    <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">WhatsApp</th>
                        <th class="px-4 py-3 text-center">Booking</th>
                        <th class="px-4 py-3 text-right">Pengeluaran</th>
                        <th class="px-4 py-3 text-center">Kunjungan Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($visitors as $visitor)
                        @php $stat = $statsByVisitor->get($visitor->id); @endphp
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-gray-800">{{ $visitor->name }}</span>
                                    @if(($stat->bookings ?? 0) > 1)
                                        <span class="rounded-full bg-lime-100 px-2 py-0.5 text-[9px] font-bold text-lime-700 ring-1 ring-lime-200">Langganan</span>
                                    @endif
                                </div>
                                @if($visitor->email)
                                    <p class="text-[10px] text-gray-400">{{ $visitor->email }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $visitor->whatsapp_number ?: '-' }}</td>
                            <td class="px-4 py-3 text-center tabular-nums">{{ number_format((int) ($stat->bookings ?? 0)) }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-emerald-700">Rp {{ number_format((float) ($stat->spending ?? 0), 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center text-xs text-gray-600">
                                {{ $stat && $stat->last_visit ? \Illuminate\Support\Carbon::parse($stat->last_visit)->translatedFormat('d M Y') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada data tamu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($visitors->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                <div>{{ $visitors->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection