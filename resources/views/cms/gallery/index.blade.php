@extends('layouts.app')

@section('title', 'Galeri — SIRESTEDUH')

@section('content')
<div class="min-h-screen bg-[#FAFAF7] pb-16">
    <div class="mx-auto max-w-6xl px-4 pt-10 sm:px-6">

        <header class="mb-8 max-w-2xl">
            <h1 class="font-display text-3xl font-bold tracking-tight text-[#14231A] sm:text-4xl">Galeri Teduh</h1>
            <p class="mt-3 text-sm leading-relaxed text-stone-600 sm:text-base">
                Potret sendang & sungai di bawah area tenda, Teduh Café, api unggun, dan jalur pendakian — klik foto untuk melihat penuh.
            </p>
        </header>

        @if($items->isEmpty())
            <div class="rounded-2xl border border-stone-200 bg-white px-6 py-12 text-center">
                <p class="text-3xl">📷</p>
                <p class="mt-3 text-sm font-semibold text-stone-600">Galeri masih kosong</p>
                <p class="mt-1 text-xs text-stone-400">Foto-foto destinasi akan tampil di sini.</p>
            </div>
        @else
            {{-- Masonry: kolom CSS, gambar avoid-break --}}
            <div class="columns-2 gap-3 sm:columns-3 lg:columns-4">
                @foreach($items as $index => $item)
                    <figure class="mb-3 break-inside-avoid">
                        <button type="button" class="lightbox-trigger block w-full overflow-hidden rounded-xl"
                                data-index="{{ $index }}" aria-label="Perbesar foto: {{ $item->caption ?: 'galeri' }}">
                            <img src="{{ $item->url() }}" alt="{{ $item->caption ?: 'Foto galeri Teduh' }}" loading="lazy"
                                 class="w-full rounded-xl object-cover outline outline-1 outline-offset-[-1px] outline-black/10 transition hover:opacity-90">
                        </button>
                        @if($item->caption)
                            <figcaption class="mt-1.5 px-1 text-[11px] leading-snug text-stone-500">{{ $item->caption }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        @endif

        <p class="mt-10 text-center text-xs text-stone-500">
            Baca cerita perjalanan di <a href="{{ route('artikel.index') }}" class="font-bold text-[#2F6B4F] hover:underline">Cerita dari Teduh</a>
        </p>
    </div>

    {{-- Lightbox --}}
    @if($items->isNotEmpty())
        <div id="lightbox" class="fixed inset-0 z-[90] hidden items-center justify-center bg-black/85 p-4" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
            <button type="button" id="lightbox-close" class="absolute right-4 top-4 rounded-full bg-white/10 px-3 py-1.5 text-sm font-bold text-white transition hover:bg-white/20" aria-label="Tutup">✕</button>
            <button type="button" id="lightbox-prev" class="absolute left-3 top-1/2 -translate-y-1/2 rounded-full bg-white/10 px-3 py-2 text-lg font-bold text-white transition hover:bg-white/20" aria-label="Foto sebelumnya">‹</button>
            <button type="button" id="lightbox-next" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-full bg-white/10 px-3 py-2 text-lg font-bold text-white transition hover:bg-white/20" aria-label="Foto berikutnya">›</button>
            <div class="max-w-4xl text-center">
                <img id="lightbox-img" src="" alt="" class="mx-auto max-h-[78vh] w-auto rounded-xl outline outline-1 outline-offset-[-1px] outline-white/20">
                <p id="lightbox-caption" class="mt-3 text-sm text-white/80"></p>
            </div>
        </div>

        <script>
            (function () {
                const photos = [
                    @foreach($items as $item)
                    { src: @json($item->url()), caption: @json($item->caption) },
                    @endforeach
                ];

                const box = document.getElementById('lightbox');
                const img = document.getElementById('lightbox-img');
                const cap = document.getElementById('lightbox-caption');
                let current = 0;

                function show(i) {
                    current = (i + photos.length) % photos.length;
                    img.src = photos[current].src;
                    img.alt = photos[current].caption || 'Foto galeri Teduh';
                    cap.textContent = photos[current].caption || '';
                }

                function open(i) {
                    show(i);
                    box.classList.remove('hidden');
                    box.classList.add('flex');
                }

                function close() {
                    box.classList.add('hidden');
                    box.classList.remove('flex');
                }

                document.querySelectorAll('.lightbox-trigger').forEach((btn) => {
                    btn.addEventListener('click', () => open(Number(btn.dataset.index)));
                });

                document.getElementById('lightbox-close').addEventListener('click', close);
                document.getElementById('lightbox-prev').addEventListener('click', () => show(current - 1));
                document.getElementById('lightbox-next').addEventListener('click', () => show(current + 1));
                box.addEventListener('click', (e) => { if (e.target === box) close(); });
                document.addEventListener('keydown', (e) => {
                    if (box.classList.contains('hidden')) return;
                    if (e.key === 'Escape') close();
                    if (e.key === 'ArrowLeft') show(current - 1);
                    if (e.key === 'ArrowRight') show(current + 1);
                });
            })();
        </script>
    @endif
</div>
@endsection