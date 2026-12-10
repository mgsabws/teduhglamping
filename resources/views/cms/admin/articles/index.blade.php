@extends('layouts.cms')
@section('page-title', 'Artikel')

@section('content')
<div class="space-y-6">

    {{-- Manuscript sheet: form buat/edit --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 border-l-4 border-l-emerald-600 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="font-display text-base font-semibold text-stone-900">{{ $editing ? 'Edit artikel: '.$editing->title : 'Tulis artikel baru' }}</h2>
            <p class="mt-0.5 text-xs text-stone-400">Judul menjadi slug otomatis · isi lewat editor (format teks seperti Word) · cover & kategori opsional</p>
        </div>
        <form method="POST" action="{{ $editing ? route('cms.articles.update', $editing) : route('cms.articles.store') }}" enctype="multipart/form-data" class="grid gap-4 px-5 py-4 sm:grid-cols-2">
            @csrf
            @if($editing) @method('PUT') @endif
            @if($errors->any())
                {{-- Banner global: alasan gagal simpan SELALU terlihat,
                     tidak tersembunyi di bawah scroll. --}}
                <div class="sm:col-span-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3">
                    <p class="text-xs font-bold text-rose-700">Belum bisa disimpan — periksa isian berikut:</p>
                    <ul class="mt-1 list-inside list-disc text-xs text-rose-600">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-600" for="a-title">Judul</label>
                <input id="a-title" type="text" name="title" required maxlength="200" value="{{ old('title', $editing?->title) }}"
                       class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>
            <div>
                <label class="text-xs font-semibold text-stone-600" for="a-category">Kategori</label>
                <select id="a-category" name="category"
                        class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">Tanpa kategori</option>
                    @foreach(\App\Models\Article::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $editing?->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-semibold text-stone-600" for="a-excerpt">Ringkasan pendek</label>
                <input id="a-excerpt" type="text" name="excerpt" maxlength="500" value="{{ old('excerpt', $editing?->excerpt) }}"
                       class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-600" for="a-body">Isi artikel</label>
                <x-rich-editor id="a-body" name="body" :value="old('body', $editing?->body ?? '')" />
                <p class="mt-1 text-[11px] text-stone-400">Editor gaya Word — pilih teks lalu format (tebal, judul, daftar, kutipan, rata, tautan). HTML tersanitasi otomatis saat disimpan.</p>
            </div>
            <div>
                <label class="text-xs font-semibold text-stone-600" for="a-cover">Cover gambar</label>
                <input id="a-cover" type="file" name="cover_image" accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-600 outline-none transition file:mr-3 file:rounded-md file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                @if($editing?->coverUrl())
                    <p class="mt-1 text-[11px] text-stone-400">Cover saat ini terpasang — unggah baru untuk mengganti.</p>
                @endif
                @error('cover_image') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-semibold text-stone-600" for="a-date">Tanggal tayang</label>
                <input id="a-date" type="date" name="published_at" value="{{ old('published_at', $editing?->published_at?->toDateString() ?? now('Asia/Jakarta')->toDateString()) }}"
                       class="rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 [color-scheme:light]">
                <label class="mt-1 inline-flex items-center gap-2 text-xs font-semibold text-stone-700">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $editing?->is_published))
                           class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                    Tayangkan (tanggal depan = terjadwal, tayang otomatis saatnya)
                </label>
                <label class="mt-1 inline-flex items-center gap-2 text-xs font-semibold text-stone-700">
                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $editing?->is_pinned))
                           class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                    Pin unggulan (paling atas /artikel)
                </label>
            </div>
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-600" for="a-images">Foto tambahan (maks 5, tampil di halaman baca)</label>
                <input id="a-images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-600 outline-none transition file:mr-3 file:rounded-md file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                @error('images') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                @error('images.*') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-emerald-700 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98] sm:w-auto sm:px-6">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan artikel' }}
                </button>
                @if($editing)
                    <a href="{{ route('cms.articles.index') }}" class="ml-2 rounded-lg border border-stone-300 px-3 py-2.5 text-sm font-bold text-stone-500 transition hover:bg-stone-50">Batal</a>
                @endif
            </div>
            @error('title') <p class="text-xs text-rose-600 sm:col-span-2">{{ $message }}</p> @enderror
            @error('body') <p class="text-xs text-rose-600 sm:col-span-2">{{ $message }}</p> @enderror
        </form>

        {{-- Foto terpasang: form hapus DI LUAR form utama (form bersarang
             diabaikan browser → tombol ✕ malah mensubmit form simpan). --}}
        @if($editing && $editing->images->isNotEmpty())
            <div class="border-t border-stone-100 px-5 py-4">
                <p class="text-xs font-semibold text-stone-600">Foto terpasang (klik ✕ untuk menghapus)</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach($editing->images as $img)
                        <div class="relative">
                            <img src="{{ route('storage.fallback', ['path' => $img->path], false) }}" alt="{{ $img->alt ?: 'Foto artikel' }}"
                                 class="h-16 w-20 rounded-lg object-cover outline outline-1 outline-offset-[-1px] outline-black/10">
                            <form method="POST" action="{{ route('cms.articles.images.destroy', [$editing, $img]) }}"
                                  onsubmit="return confirm('Hapus foto ini dari artikel? File ikut terhapus.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="absolute -right-1.5 -top-1.5 rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white shadow" aria-label="Hapus foto">✕</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- Ledger daftar artikel --}}
    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="font-display text-base font-semibold text-stone-900">Daftar artikel</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-stone-50">
                    <tr class="border-b border-stone-100 text-left text-xs font-semibold text-stone-500">
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Tayang</th>
                        <th class="px-4 py-3">Dibaca</th>
                        <th class="px-4 py-3">Penulis</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($articles as $article)
                        @php
                            $status = ! $article->is_published
                                ? ['label' => 'DRAF', 'dot' => 'bg-stone-400']
                                : ($article->published_at && $article->published_at->toDateString() > now('Asia/Jakarta')->toDateString()
                                    ? ['label' => 'TERJADWAL', 'dot' => 'bg-sky-500']
                                    : ['label' => 'TERBIT', 'dot' => 'bg-emerald-600']);
                        @endphp
                        <tr class="transition-colors hover:bg-emerald-50/40">
                            <td class="px-5 py-3 font-display text-sm font-semibold text-stone-900">{{ $article->title }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-stone-600">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $status['dot'] }}"></span>{{ $status['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-stone-600">{{ $article->published_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3 tabular-nums text-stone-600">{{ $article->reads_count }}×</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $article->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('artikel.show', $article->slug) }}" target="_blank" rel="noopener"
                                       class="rounded-md border border-stone-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-stone-600 transition hover:border-emerald-400 hover:text-emerald-700">Lihat</a>
                                    <a href="{{ route('cms.articles.index', ['edit' => $article->id]) }}"
                                       class="rounded-md border border-stone-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-stone-600 transition hover:border-amber-400 hover:text-amber-700">Edit</a>
                                    <form method="POST" action="{{ route('cms.articles.destroy', $article) }}"
                                          onsubmit="return confirm('Hapus artikel {{ $article->title }}? File cover ikut terhapus.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-stone-400">Belum ada artikel — tulis yang pertama di form atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection