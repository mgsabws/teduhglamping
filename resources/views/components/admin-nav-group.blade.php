@props(['groupKey', 'label', 'items'])

{{--
    Grup navigasi sidebar admin — KOMPONEN ringkas:
    - header klik untuk lipat/buka (chevron), state per grup di-persist
      ke localStorage via navGroups + toggleNavGroup() di adminNotifications;
    - grup "Sistem" default terlipat (menu jarang dipakai tidak memenuhi sidebar);
    - mode collapsed (ikon saja) mengabaikan lipatan — semua ikon tampil;
    - densitas compact: item py-2, ikon 32px, header rapat.
--}}
<div class="mb-2 border-t border-white/5 pt-2 first:border-0 first:pt-0">
    <button type="button" @click="toggleNavGroup('{{ $groupKey }}')"
            class="mb-1 flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-300/60 transition hover:text-emerald-200"
            x-show="!mini" x-cloak
            aria-label="Lipat/buka grup {{ $label }}">
        <span>{{ $label }}</span>
        <svg class="h-3 w-3 shrink-0 transition-transform duration-200" :class="navGroups['{{ $groupKey }}'] ? '' : '-rotate-90'"
             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div :class="mini ? 'space-y-0.5' : 'ml-3 space-y-0.5 border-l border-emerald-500/20 pl-2'"
         x-show="collapsed || navGroups['{{ $groupKey }}']" x-cloak>
        @foreach($items as $item)
            @php $active = request()->routeIs($item['pattern']); @endphp
            <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
               title="{{ $item['label'] }}"
               :class="mini ? 'justify-center px-0' : 'justify-start px-2.5 gap-2.5'"
               class="group relative flex items-center py-2 rounded-xl transition-all duration-200 ease-out border-l-2
                      {{ $active
                          ? 'bg-gradient-to-r from-emerald-400/20 to-teal-400/5 border-emerald-400 text-white'
                          : 'border-transparent text-emerald-200/70 hover:bg-emerald-500/10 hover:text-white hover:translate-x-1' }}">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-base transition-all duration-200
                             {{ $active ? 'bg-emerald-400/15 ring-1 ring-emerald-300/25' : 'bg-emerald-500/10 group-hover:bg-emerald-500/20 opacity-70 group-hover:opacity-100' }}">
                    <x-sidebar-icon :pattern="$item['pattern']"/>
                </span>
                <span class="truncate text-[13px] font-medium" x-show="!mini" x-cloak>{{ $item['label'] }}</span>
                @if(str_starts_with($item['pattern'], 'admin.verification'))
                    <span x-show="count > 0 && !mini" x-cloak
                          class="ml-auto mr-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-emerald-400 px-1 text-[9px] font-extrabold leading-none text-white"
                          x-text="count" title="Pembayaran menunggu verifikasi"></span>
                @endif
                @if($active)
                    <span class="ml-auto mr-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"
                          x-show="!mini" x-cloak></span>
                @endif
            </a>
        @endforeach
    </div>
</div>