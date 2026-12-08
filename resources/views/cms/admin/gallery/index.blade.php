@extends('layouts.cms')
@section('page-title', 'Galeri')

@section('content')
<div class="space-y-5">

    {{-- Form unggah --}}
    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="text-sm font-bold text-stone-800">⬆️ Unggah foto galeri</h2>
            <p class="text-[10px] text-stone-400">Batch sampai 10 foto (jpeg/png/webp, maks 5 MB per foto) · caption opsional untuk satu batch</p>
        </div>
        <form method="POST" action="{{ route('cms.gallery.store') }}" enctype="multipart/form-data" class="grid gap-3 px-5 py-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-500" for="g-images">Foto-foto *</label>
                <input id="g-images" type="file" name="images[]" multiple required accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2 text-sm text-stone-600 outline-none transition file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-700 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                @error('images') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                @error('images.*') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-500" for="g-caption">Caption (opsional, berlaku untuk batch ini)</label>
                <input id="g-caption" type="text" name="caption" maxlength="255" placeholder="mis. Sendang di bawah area tenda"
                       value="{{ old('caption') }}"
                       class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-xl bg-emerald-700 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98] sm:w-auto sm:px-6">Unggah ke galeri</button>
            </div>
        </form>
    </section>

    {{-- Grid galeri --}}
    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="text-sm font-bold text-stone-800">Foto di galeri publik ({{ $items->count() }})</h2>
        </div>
        @if($items->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-400">Galeri kosong — unggah foto pertama di form atas.</p>
        @else
            <div class="grid grid-cols-2 gap-3 px-5 py-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach($items as $item)
                    <figure class="overflow-hidden rounded-xl border border-stone-200">
                        <img src="{{ $item->url() }}" alt="{{ $item->caption ?: 'Foto galeri' }}" loading="lazy"
                             class="aspect-square w-full object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                        <figcaption class="flex items-center justify-between gap-2 px-2 py-1.5">
                            <span class="truncate text-[10px] text-stone-500" title="{{ $item->caption }}">{{ $item->caption ?: '—' }}</span>
                            <form method="POST" action="{{ route('cms.gallery.destroy', $item) }}"
                                  onsubmit="return confirm('Hapus foto ini dari galeri? File ikut terhapus.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="shrink-0 rounded-lg border border-rose-100 bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-600 transition hover:bg-rose-100">Hapus</button>
                            </form>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </section>

    <p class="pb-2 text-center text-[10px] text-stone-400">
        Galeri tampil publik di /galeri · urutan unggah = urutan tampil · semua unggahan/hapus tercatat di Log Aktivitas
    </p>
</div>
@endsection