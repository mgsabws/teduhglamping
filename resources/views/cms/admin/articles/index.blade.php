@extends('layouts.cms')
@section('page-title', 'Artikel')

@section('content')
<div class="space-y-5">

    {{-- Form buat / edit --}}
    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="text-sm font-bold text-stone-800">{{ $editing ? '✏️ Edit artikel: '.$editing->title : '✍️ Tulis artikel baru' }}</h2>
            <p class="text-[10px] text-stone-400">Judul → slug otomatis · body teks polos (paragraf dipisah baris kosong) · cover opsional</p>
        </div>
        <form method="POST" action="{{ $editing ? route('cms.articles.update', $editing) : route('cms.articles.store') }}" enctype="multipart/form-data" class="grid gap-3 px-5 py-4 sm:grid-cols-2">
            @csrf
            @if($editing) @method('PUT') @endif
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-500" for="a-title">Judul *</label>
                <input id="a-title" type="text" name="title" required maxlength="200" value="{{ old('title', $editing?->title) }}"
                       class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
            </div>
            <div>
                <label class="text-xs font-semibold text-stone-500" for="a-category">Kategori</label>
                <select id="a-category" name="category"
                        class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                    <option value="">— tanpa kategori —</option>
                    @foreach(\App\Models\Article::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $editing?->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-500" for="a-excerpt">Ringkasan (excerpt)</label>
                <input id="a-excerpt" type="text" name="excerpt" maxlength="500" value="{{ old('excerpt', $editing?->excerpt) }}"
                       class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
            </div>
            <div class="sm:col-span-2">
                <label class="text-xs font-semibold text-stone-500" for="a-body">Isi artikel *</label>
                <textarea id="a-body" name="body" required rows="10"
                          class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-sm leading-relaxed outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">{{ old('body', $editing?->body) }}</textarea>
                <p class="mt-1 text-[10px] text-stone-400">Paragraf baru = baris kosong. Teks dirender apa adanya (aman, tanpa HTML).</p>
            </div>
            <div>
                <label class="text-xs font-semibold text-stone-500" for="a-cover">Cover gambar</label>
                <input id="a-cover" type="file" name="cover_image" accept="image/jpeg,image/png,image/jpg,image/webp"
                       class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2 text-sm text-stone-600 outline-none transition file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-700 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30">
                @if($editing?->coverUrl())
                    <p class="mt-1 text-[10px] text-stone-400">Cover saat ini terpasang — unggah baru untuk mengganti.</p>
                @endif
                @error('cover_image') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col gap-2">
                <label class="text-xs font-semibold text-stone-500" for="a-date">Tanggal terbit</label>
                <input id="a-date" type="date" name="published_at" value="{{ old('published_at', $editing?->published_at?->toDateString() ?? $today) }}"
                       class="rounded-xl border border-stone-200 bg-stone-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-400/30 [color-scheme:light]">
                <label class="mt-1 inline-flex items-center gap-2 text-xs font-semibold text-stone-600">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $editing?->is_published))
                           class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-400">
                    Terbitkan (tampil publik di /artikel)
                </label>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-xl bg-emerald-700 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98] sm:w-auto sm:px-6">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan artikel' }}
                </button>
                @if($editing)
                    <a href="{{ route('cms.articles.index') }}" class="ml-2 rounded-xl border border-stone-200 px-3 py-2.5 text-sm font-bold text-stone-500 transition hover:bg-stone-50">Batal</a>
                @endif
            </div>
            @error('title') <p class="text-xs text-rose-600 sm:col-span-2">{{ $message }}</p> @enderror
            @error('body') <p class="text-xs text-rose-600 sm:col-span-2">{{ $message }}</p> @enderror
        </form>
    </section>

    {{-- Daftar artikel --}}
    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="text-sm font-bold text-stone-800">Daftar Artikel</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-stone-50/90">
                    <tr class="border-b border-stone-100 text-left text-xs font-semibold text-stone-500">
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Terbit</th>
                        <th class="px-4 py-3">Penulis</th>
                        <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($articles as $article)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-4 py-3 font-semibold text-stone-800">{{ $article->title }}</td>
                            <td class="px-4 py-3">
                                @if(! $article->is_published)
                                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-[10px] font-bold text-stone-500 ring-1 ring-stone-200">DRAF</span>
                                @elseif($article->published_at && $article->published_at->toDateString() > now('Asia/Jakarta')->toDateString())
                                    <span class="rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-bold text-sky-700 ring-1 ring-sky-200">TERJADWAL</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">TERBIT</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 tabular-nums text-stone-600">{{ $article->published_at?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">{{ $article->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 pr-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('artikel.show', $article->slug) }}" target="_blank" rel="noopener"
                                       class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-stone-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">Lihat</a>
                                    <a href="{{ route('cms.articles.index', ['edit' => $article->id]) }}"
                                       class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-stone-600 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700">Edit</a>
                                    <form method="POST" action="{{ route('cms.articles.destroy', $article) }}"
                                          onsubmit="return confirm('Hapus artikel {{ $article->title }}? File cover ikut terhapus.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-stone-400">Belum ada artikel — tulis yang pertama di form atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection