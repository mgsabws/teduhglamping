{{-- Bottom navigation bar — gaya aplikasi mobile pada umumnya (area check-in) --}}
<nav class="fixed inset-x-0 bottom-0 z-40 bg-teal-900/95 backdrop-blur border-t border-teal-800 pb-safe">
    <div class="grid grid-cols-5 h-16 max-w-5xl mx-auto">
        @php($is = fn (string $route) => request()->routeIs($route))
        <a href="{{ route('checkin.officer.index') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.index') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.index') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Scanner</span>
        </a>
        <a href="{{ route('checkin.officer.tamu') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.tamu') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3m-6 3a3 3 0 103-3"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.tamu') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Tamu</span>
        </a>
        <a href="{{ route('checkin.officer.display') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.display') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.display') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Display</span>
        </a>
        <a href="{{ route('checkin.officer.tiket') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.tiket') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.tiket') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Tiket</span>
        </a>
        <a href="{{ route('checkin.officer.riwayat') }}"
           class="flex flex-col items-center justify-center gap-0.5 {{ $is('checkin.officer.riwayat') ? 'text-teal-300' : 'text-teal-500/70 hover:text-teal-300' }} transition">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[9px] sm:text-[10px] font-semibold {{ $is('checkin.officer.riwayat') ? 'border-t-2 border-teal-400 pt-0.5' : '' }}">Riwayat</span>
        </a>
    </div>
</nav>