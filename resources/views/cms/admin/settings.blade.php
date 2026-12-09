@extends('layouts.cms')
@section('page-title', 'Pengaturan CMS')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <header>
        <h1 class="font-display text-2xl font-semibold text-stone-900 sm:text-3xl">Pengaturan Media Sosial</h1>
        <p class="mt-1 text-sm text-stone-500">
            Tautan Instagram & TikTok resmi Teduh — tampil di footer situs dan kartu kontak beranda.
            Kosongkan lalu simpan untuk menyembunyikan.
        </p>
    </header>

    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 px-5 py-3">
            <h2 class="text-sm font-bold text-stone-700">Kanal resmi</h2>
        </div>

        <form method="POST" action="{{ route('cms.settings.update') }}" class="space-y-6 px-5 py-5">
            @csrf
            @method('PUT')

            <div class="space-y-5">
                <h3 class="text-xs font-bold text-stone-500">PROFIL — tampil di footer & kartu kontak beranda</h3>
                @foreach([
                    'instagram' => ['label' => 'Instagram', 'placeholder' => 'https://www.instagram.com/teduhglamping atau teduhglamping', 'hint' => 'Tautan profil Instagram BUMDes / Teduh Glamping.'],
                    'tiktok' => ['label' => 'TikTok', 'placeholder' => 'https://www.tiktok.com/@teduhglamping atau @teduhglamping', 'hint' => 'Tautan profil TikTok (dengan @ di depan nama akun).'],
                ] as $key => $meta)
                    <div>
                        <label for="social-{{ $key }}" class="mb-1.5 block text-sm font-semibold text-stone-700">{{ $meta['label'] }}</label>
                        <input id="social-{{ $key }}" type="text" name="{{ $key }}" maxlength="255"
                               value="{{ old($key, $$key) }}" placeholder="{{ $meta['placeholder'] }}"
                               class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                        @error($key)
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-stone-400">{{ $meta['hint'] }} Nama akun saja otomatis menjadi URL platform.</p>
                    </div>
                @endforeach
            </div>

            <div class="space-y-5 border-t border-stone-100 pt-5">
                <h3 class="text-xs font-bold text-stone-500">KONTEN TERSEMAT — tampil asli di beranda (widget resmi platform)</h3>
                <div>
                    <label for="social-instagram_embed" class="mb-1.5 block text-sm font-semibold text-stone-700">Postingan Instagram</label>
                    <input id="social-instagram_embed" type="text" name="instagram_embed" maxlength="255"
                           value="{{ old('instagram_embed', $instagram_embed) }}" placeholder="https://www.instagram.com/p/XXXXXXXXXXX/"
                           class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    @error('instagram_embed')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-stone-400">Salin URL postingan/reel dari aplikasi Instagram (titik tiga → Salin tautan). Postingan tampil apa adanya di beranda.</p>
                </div>
                <div>
                    <label for="social-tiktok_embed" class="mb-1.5 block text-sm font-semibold text-stone-700">Video TikTok</label>
                    <input id="social-tiktok_embed" type="text" name="tiktok_embed" maxlength="255"
                           value="{{ old('tiktok_embed', $tiktok_embed) }}" placeholder="https://www.tiktok.com/@akun/video/1234567890123"
                           class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    @error('tiktok_embed')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-stone-400">Salin URL video dari aplikasi TikTok (Bagikan → Salin tautan). Video tampil sebagai player resmi di beranda.</p>
                </div>
            </div>

            <button type="submit" class="rounded-lg bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98]">
                Simpan tautan
            </button>
        </form>
    </section>
</div>
@endsection