@extends('layouts.cms')
@section('page-title', 'Galeri')

@section('content')
<div class="space-y-6">

    {{-- Manuscript sheet: unggah --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 border-l-4 border-l-emerald-600 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="font-display text-base font-semibold text-stone-900">Unggah foto galeri</h2>
            <p class="mt-0.5 text-xs text-stone-400">Batch sampai 10 foto (jpeg/png/webp, maks 5 MB per foto) · caption opsional untuk satu batch</p>
        </div>
        <form method="POST" action="{{ route('cms.gallery.store') }}" enctype="multipart/form-data" class="grid gap-4 px-5 py-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-600" for="g-images">Foto-foto</label>
                <input id="g-images" type="file" name="images[]" multiple required accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-600 outline-none transition file:mr-3 file:rounded-md file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                @error('images') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                @error('images.*') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-600" for="g-caption">Caption (opsional, berlaku untuk batch ini)</label>
                <input id="g-caption" type="text" name="caption" maxlength="255" placeholder="mis. Sendang di bawah area tenda"
                       value="{{ old('caption') }}"
                       class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-emerald-700 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98] sm:w-auto sm:px-6">Unggah ke galeri</button>
            </div>
        </form>
    </section>

    {{-- Grid galeri publik --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-stone-100 px-5 py-3">
            <h2 class="font-display text-base font-semibold text-stone-900">Foto di galeri publik</h2>
            <span class="text-xs font-semibold text-stone-400">{{ $items->count() }} foto</span>
        </div>
        @if($items->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-400">
                Galeri kosong — unggah foto pertama di form atas.
            </p>
        @else
            <div class="grid grid-cols-2 gap-3 px-5 py-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach($items as $item)
                    <figure class="group overflow-hidden rounded-lg border border-stone-200 {{ $item->is_published ? '' : 'opacity-70' }}">
                        <div class="relative">
                            <img src="{{ $item->url() }}" alt="{{ $item->caption ?: 'Foto galeri' }}" loading="lazy"
                                 class="aspect-square w-full object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                            @unless($item->is_published)
                                <span class="absolute left-1.5 top-1.5 rounded-md bg-stone-900/80 px-1.5 py-0.5 text-[9px] font-bold text-white">Tidak tayang</span>
                            @endunless
                            <form method="POST" action="{{ route('cms.gallery.destroy', $item) }}"
                                  onsubmit="return confirm('Hapus foto ini dari galeri? File ikut terhapus.');"
                                  class="absolute right-1.5 top-1.5 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-md bg-white/90 px-2 py-1 text-[10px] font-bold text-rose-600 shadow transition hover:bg-rose-50" aria-label="Hapus foto">Hapus</button>
                            </form>
                        </div>
                        <figcaption class="px-2 py-1.5 text-[11px] leading-snug text-stone-500">{{ $item->caption ?: '—' }}</figcaption>
                        {{-- Urutkan: tukar posisi dengan tetangga tampilan --}}
                        <div class="flex items-center gap-1 border-t border-stone-100 px-2 py-1.5">
                            <form method="POST" action="{{ route('cms.gallery.move', $item) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" class="rounded-md border border-stone-300 px-2 py-0.5 text-[11px] font-bold text-stone-600 transition hover:border-emerald-400 hover:text-emerald-700" aria-label="Naikkan urutan foto">↑</button>
                            </form>
                            <form method="POST" action="{{ route('cms.gallery.move', $item) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" class="rounded-md border border-stone-300 px-2 py-0.5 text-[11px] font-bold text-stone-600 transition hover:border-emerald-400 hover:text-emerald-700" aria-label="Turunkan urutan foto">↓</button>
                            </form>
                            <span class="ml-auto text-[10px] tabular-nums text-stone-400">#{{ $item->sort_order }}</span>
                        </div>
                        {{-- Edit inline: caption + toggle tayang (native details, tanpa JS) --}}
                        <details class="border-t border-stone-100">
                            <summary class="cursor-pointer select-none px-2 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:text-emerald-900">Edit</summary>
                            <form method="POST" action="{{ route('cms.gallery.update', $item) }}" class="grid gap-2 px-2 pb-2">
                                @csrf @method('PUT')
                                <input type="text" name="caption" maxlength="255" value="{{ $item->caption }}" placeholder="Caption foto"
                                       class="w-full rounded-md border border-stone-300 bg-white px-2 py-1.5 text-[11px] outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                                <label class="flex items-center gap-1.5 text-[10px] font-semibold text-stone-600">
                                    <input type="hidden" name="is_published" value="0">
                                    <input type="checkbox" name="is_published" value="1" @checked($item->is_published)
                                           class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                    Tampilkan di galeri publik
                                </label>
                                <button type="submit" class="rounded-md bg-emerald-700 px-2.5 py-1.5 text-[10px] font-bold text-white transition hover:bg-emerald-800">Simpan perubahan</button>
                            </form>
                        </details>
                    </figure>
                @endforeach
            </div>
        @endif
    </section>

    <p class="pb-2 text-center text-xs text-stone-400">
        Galeri tampil publik di /galeri · urutan unggah = urutan tampil · semua unggahan & hapus tercatat di Log Aktivitas
    </p>
</div>
@endsection