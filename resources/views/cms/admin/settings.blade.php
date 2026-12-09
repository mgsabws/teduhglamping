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

        <form method="POST" action="{{ route('cms.settings.update') }}" class="space-y-5 px-5 py-5">
            @csrf
            @method('PUT')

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

            <button type="submit" class="rounded-lg bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 active:scale-[0.98]">
                Simpan tautan
            </button>
        </form>
    </section>
</div>
@endsection