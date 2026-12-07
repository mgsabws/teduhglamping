@props(['name'])

{{--
    Ikon tunggal satu sistem untuk seluruh aplikasi (Heroicons v2 outline + Lucide
    untuk gap: food/tent/trophy/bot). Semua stroke currentColor, viewBox 24,
    stroke-width 2 — konsisten dengan better-ui "one SVG, recolored per state".
    Pemakaian: <x-icon name="ticket" class="w-4 h-4" />
--}}
<svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
@switch($name)
    {{-- Navigasi & utama --}}
    @case('home')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        @break
    @case('ticket')
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
        @break
    @case('calendar')
        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        @break
    @case('clock')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        @break
    @case('map-pin')
        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
        @break
    @case('phone')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 7V5z" />
        @break
    @case('mail')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        @break
    @case('globe')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.949M15.655 3.855A9 9 0 1112 3c.97 0 1.89.2 2.72.565M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        @break
    @case('car')
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 002 12v4c0 .6.4 1 1 1h2" />
        <circle cx="7" cy="17" r="2" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17h6" />
        <circle cx="17" cy="17" r="2" />
        @break

    {{-- Kategori produk & tipe unit --}}
    @case('utensils')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M7 2v20" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7" />
        @break
    @case('coffee')
        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 110 8h-1" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8h14v9a4 4 0 01-4 4H7a4 4 0 01-4-4V8z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 2v2m4-2v2m4-2v2" />
        @break
    @case('gift')
        <path stroke-linecap="round" stroke-linejoin="round" d="M20 12v10H4V12" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M2 7h20v5H2z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 22V7" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z" />
        @break
    @case('shirt')
        <path stroke-linecap="round" stroke-linejoin="round" d="M20.38 3.46 16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.3l.58 3.47a1 1 0 00.99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 002-2V10h2.15a1 1 0 00.99-.84l.58-3.47a2 2 0 00-1.34-2.3z" />
        @break
    @case('store')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.8-5.4A1 1 0 015.73 3h12.54a1 1 0 01.93.6L21 9" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 9v11a1 1 0 001 1h14a1 1 0 001-1V9" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21v-6h6v6" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9h18" />
        @break
    @case('package')
        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        @break
    @case('tent')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4L3 20h18L12 4z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l3-5 3 5" />
        @break
    @case('building')
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 22V4a1 1 0 011-1h10a1 1 0 011 1v18" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6h4m-4 4h4m-4 4h4" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M2 22h20" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M10 22v-4h4v4" />
        @break
    @case('mountain')
        <path stroke-linecap="round" stroke-linejoin="round" d="M8 3l4 8 5-5 5 15H2L8 3z" />
        @break

    {{-- Pembayaran --}}
    @case('banknotes')
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
        @break
    @case('device-phone')
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
        @break
    @case('qr-code')
        <rect width="5" height="5" x="3" y="3" rx="1" />
        <rect width="5" height="5" x="16" y="3" rx="1" />
        <rect width="5" height="5" x="3" y="16" rx="1" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 16h-3a2 2 0 00-2 2v3" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21v.01M12 7v3a2 2 0 01-2 2H7M3 12h.01M12 3h.01M12 16h.01M16 12h1M21 12v.01M12 21v-1" />
        @break
    @case('bank')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 22h18" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18v-7m4 7v-7m4 7v-7m4 7v-7" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2l8 5H4l8-5z" />
        @break
    @case('credit-card')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
        @break

    {{-- Aksi --}}
    @case('search')
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
        @break
    @case('trash')
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
        @break
    @case('download')
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
        @break
    @case('upload')
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15V3m0 0L8 7m4-4l4 4" />
        @break
    @case('printer')
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" />
        <rect x="6" y="14" width="12" height="8" rx="1" />
        @break
    @case('share')
        <circle cx="18" cy="5" r="3" />
        <circle cx="6" cy="12" r="3" />
        <circle cx="18" cy="19" r="3" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.59 13.51l6.83 3.98m-.01-7.99l-6.82 3.98" />
        @break
    @case('pencil')
        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
        @break
    @case('refresh')
        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
        @break
    @case('eye')
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        @break
    @case('send')
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.125A59.769 59.769 0 0121.485 12 59.768 59.768 0 013.27 20.875L5.999 12zm0 0h7.5" />
        @break
    @case('chat-bubble')
        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
        @break
    @case('bot')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8V4H8" />
        <rect width="16" height="12" x="4" y="8" rx="2" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M2 14h2m16 0h2M15 13v2m-6-2v2" />
        @break
    @case('camera')
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
        @break
    @case('photo')
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.514-5.514a2.25 2.25 0 013.182 0l5.514 5.514m-14.26 0a2.25 2.25 0 01-2.25-2.25V6.75A2.25 2.25 0 014.5 4.5h15A2.25 2.25 0 0121.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25H4.5a2.25 2.25 0 01-1.937-1.103z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 8.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
        @break
    @case('clipboard')
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9h6m-6-4h6" />
        @break
    @case('document')
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        @break
    @case('notepad')
        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
        @break
    @case('paperclip')
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7.172a4 4 0 015.656 5.656l-9.193 9.193a4 4 0 01-5.656-5.656l9.193-9.193a4 4 0 015.656 5.656" />
        @break

    {{-- Status --}}
    @case('check')
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        @break
    @case('check-circle')
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        @break
    @case('x-mark')
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        @break
    @case('x-circle')
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6m0-6l6 6" />
        <circle cx="12" cy="12" r="9" />
        @break
    @case('alert-triangle')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        @break
    @case('bell')
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        @break
    @case('inbox')
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.75 1.498a2.25 2.25 0 002.01 1.244h2.236a2.25 2.25 0 002.011-1.244l.75-1.498A2.25 2.25 0 0117.89 13.5h3.86M20.25 13.5V6.75a2.25 2.25 0 00-2.25-2.25h-11.4a2.25 2.25 0 00-2.25 2.25v6.75" />
        @break
    @case('trophy')
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9H4.5a2.5 2.5 0 010-5H6" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9h1.5a2.5 2.5 0 000-5H18" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 22h16" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M18 2H6v7a6 6 0 0012 0V2z" />
        @break

    {{-- Sistem & admin --}}
    @case('cog')
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        @break
    @case('lock')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        @break
    @case('shield-check')
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 4.5-3.2 8.2-8 9.5-4.8-1.3-8-5-8-9.5V7l8-4z" />
        @break
    @case('activity')
        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
        @break
    @case('chart-bar')
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        @break
    @case('users')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
        @break
    @case('user')
        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
        @break
    @case('logout')
        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
        @break
    @case('shopping-bag')
        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        @break
    @case('sparkles')
        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z" />
        @break
    @case('star')
        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
        @break
    @case('light-bulb')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5M9.75 21h4.5m-4.5-3h4.5a2.25 2.25 0 002.25-2.25v-.62c0-.836-.37-1.627-1.03-2.155C14.16 12.34 13.5 11.24 13.5 10.5V9h-3v1.5c0 .74-.66 1.84-1.42 2.475-.66.528-1.03 1.319-1.03 2.155v.62A2.25 2.25 0 0010 18h.25" />
        @break
    @case('volume')
        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.54 8.46a5 5 0 010 7.07m3.53-10.6a10 10 0 010 14.14" />
        @break
    @case('volume-off')
        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M23 9l-6 6m0-6l6 6" />
        @break
    @case('plus')
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        @break
    @case('minus')
        <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" />
        @break
    @default
        <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4" />
@endswitch
</svg>