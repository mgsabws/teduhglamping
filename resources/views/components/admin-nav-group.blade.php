@props(['groupKey', 'label', 'items'])

{{--
    Grup navigasi sidebar admin — KOMPONEN ringkas:
    - header klik untuk lipat/buka (chevron), state per grup di-persist
      ke localStorage via navGroups + toggleNavGroup() di adminNotifications;
    - grup "Sistem" default terlipat (menu jarang dipakai tidak memenuhi sidebar);
    - mode collapsed (ikon saja) mengabaikan lipatan — semua ikon tampil;
    - densitas compact: item py-2, ikon 32px, header rapat.
--}}
<div class="mb-2">
    <button type="button" @click="toggleNavGroup('{{ $groupKey }}')"
            class="mb-1 flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1 text-[10px] font-bold text-emerald-300/50 transition hover:text-emerald-300"
            x-show="!collapsed || sidebarOpen" x-cloak
            aria-label="Lipat/buka grup {{ $label }}">
        <span>{{ $label }}</span>
        <svg class="h-3 w-3 shrink-0 transition-transform duration-200" :class="navGroups['{{ $groupKey }}'] ? '' : '-rotate-90'"
             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div class="space-y-0.5" x-show="collapsed || navGroups['{{ $groupKey }}']" x-cloak>
        @foreach($items as $item)
            @php $active = request()->routeIs($item['pattern']); @endphp
            <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
               title="{{ $item['label'] }}"
               :class="(collapsed && !sidebarOpen) ? 'justify-center px-0' : 'justify-start px-2.5 gap-2.5'"
               class="group relative flex items-center py-2 rounded-xl transition-all duration-200 ease-out border-l-2
                      {{ $active
                          ? 'bg-gradient-to-r from-lime-400/20 to-emerald-400/5 border-lime-400 text-white'
                          : 'border-transparent text-emerald-100/90 hover:bg-white/5 hover:text-white hover:translate-x-1' }}">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-base transition-all duration-200
                             {{ $active ? 'bg-lime-400/15 ring-1 ring-lime-300/25' : 'bg-white/5 group-hover:bg-white/10 opacity-75 group-hover:opacity-100' }}">
                    <x-sidebar-icon :pattern="$item['pattern']"/>
                </span>
                <span class="truncate text-[13px] font-medium" x-show="!collapsed || sidebarOpen" x-cloak>{{ $item['label'] }}</span>
                @if($active)
                    <span class="ml-auto mr-1 h-1.5 w-1.5 shrink-0 rounded-full bg-lime-400"
                          x-show="!collapsed || sidebarOpen" x-cloak></span>
                @endif
            </a>
        @endforeach
    </div>
</div>