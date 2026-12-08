{{-- Bottom navigation bar — role check-in: scanner, pesanan & antrean, jual tiket.
     Display kiosk & riwayat sudah pindah ke role kasir/admin (permintaan owner). --}}
<nav class="fixed inset-x-0 bottom-0 z-40 bg-teal-900/95 backdrop-blur border-t border-teal-800 pb-safe">
    <div class="grid grid-cols-4 h-16 max-w-5xl mx-auto">
        @php
            $is = fn (string $route) => request()->routeIs($route);
        @endphp
        <a href="{{ route('checkin.officer.index') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.index') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 001.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.index') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Scanner</span>
        </a>
        <a href="{{ route('checkin.officer.pesanan') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.pesanan') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.pesanan') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Pesanan</span>
        </a>
        <a href="{{ route('persiapan.index') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('persiapan.*') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('persiapan.*') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Persiapan</span>
        </a>
        <a href="{{ route('checkin.officer.tiket') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.tiket') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.tiket') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Tiket</span>
        </a>
    </div>
</nav>