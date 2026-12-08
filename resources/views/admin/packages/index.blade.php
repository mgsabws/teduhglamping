@extends('layouts.admin')
@section('page-title', 'Manajemen Paket')

@section('content')
<div class="space-y-4 sm:space-y-5">

    {{-- Hero --}}
    <section data-scroll-reveal class="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-700 via-teal-900 to-teal-950 px-5 py-5 text-white shadow-lg shadow-teal-900/20 sm:px-6 sm:py-6">
        <div class="tech-grid pointer-events-none absolute inset-0 opacity-[0.12]"></div>
        <div class="relative flex min-w-0 items-center gap-3.5">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-2xl ring-1 ring-teal-300/30 backdrop-blur">🏕️</span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold text-teal-200">Harga per paket / durasi</p>
                <h1 class="mt-0.5 text-xl font-extrabold tracking-tight sm:text-2xl">Manajemen Paket Glamping &amp; Aula</h1>
                <p class="mt-0.5 text-xs text-teal-100/80">Ubah harga &amp; durasi paket sendiri — tanpa deploy. Perubahan langsung berlaku di checkout &amp; POS.</p>
            </div>
        </div>
    </section>

    @foreach ([
        ['key' => 'glamping', 'label' => 'Paket Glamping', 'icon' => '⛺', 'list' => $glamping, 'class' => \App\Models\GlampingPackage::class],
        ['key' => 'aula', 'label' => 'Paket Aula', 'icon' => '🏛️', 'list' => $aula, 'class' => \App\Models\AulaPackage::class],
    ] as $section)
        @php
            $isEditingThis = $editing !== null && $editing instanceof $section['class'];
            $formAction = $isEditingThis
                ? route('api.admin.'.$section['key'].'-packages.update', $editing)
                : route('api.admin.'.$section['key'].'-packages.store');
        @endphp
        <section data-scroll-reveal class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-4 py-3">
                <h2 class="text-sm font-bold text-gray-800">{{ $section['icon'] }} {{ $section['label'] }}</h2>
            </div>

            {{-- Tabel paket --}}
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-gray-50/90">
                        <tr class="border-b border-gray-100 text-left text-xs font-semibold text-gray-500">
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Durasi</th>
                            <th class="px-4 py-3 text-right">Harga</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 pr-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($section['list'] as $package)
                            <tr class="hover:bg-teal-50/40 transition-colors {{ $isEditingThis && $editing->id === $package->id ? 'bg-teal-50' : '' }}">
                                <td class="px-4 py-3 font-mono text-[11px] font-bold text-gray-600">{{ $package->code }}</td>
                                <td class="px-4 py-3 font-semibold text-gray-800">{{ $package->name }}</td>
                                <td class="px-4 py-3 tabular-nums text-gray-600">{{ $package->duration_hours }} jam</td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums text-teal-800">Rp {{ number_format((float) $package->price, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    @if($package->is_active)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">AKTIF</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold text-gray-500 ring-1 ring-gray-200">NONAKTIF</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 pr-5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.packages.index', ['type' => $section['key'], 'edit' => $package->id]) }}"
                                           class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700">Edit</a>
                                        <form method="POST" action="{{ route('api.admin.'.$section['key'].'-packages.destroy', $package) }}"
                                              onsubmit="return confirm('Hapus paket {{ $package->name }}? Reservasi yang memakai kode paket ini tetap menyimpan catatan harganya.');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-600 transition hover:bg-rose-100">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-400">Belum ada paket.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Form buat / edit --}}
            <form method="POST" action="{{ $formAction }}" class="grid gap-3 border-t border-gray-100 bg-gray-50/50 px-4 py-4 sm:grid-cols-2 lg:grid-cols-6">
                @csrf
                @if($isEditingThis) @method('PUT') @endif
                <div>
                    <label class="text-xs font-semibold text-gray-500" for="pkg-code-{{ $section['key'] }}">Kode {{ $isEditingThis ? '' : '*' }} <span class="font-normal text-gray-400">(huruf/angka/-)</span></label>
                    <input id="pkg-code-{{ $section['key'] }}" type="text" name="code" maxlength="50" {{ $isEditingThis ? 'disabled' : 'required' }}
                           value="{{ old('code', $isEditingThis ? $editing->code : '') }}"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm font-mono outline-none transition focus:border-teal-400 focus:bg-white focus:ring-2 focus:ring-teal-400/30 disabled:text-gray-400">
                    @if($isEditingThis)
                        <input type="hidden" name="code" value="{{ $editing->code }}">
                    @endif
                </div>
                <div class="lg:col-span-2">
                    <label class="text-xs font-semibold text-gray-500" for="pkg-name-{{ $section['key'] }}">Nama paket *</label>
                    <input id="pkg-name-{{ $section['key'] }}" type="text" name="name" required maxlength="255"
                           value="{{ old('name', $isEditingThis ? $editing->name : '') }}"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-teal-400 focus:bg-white focus:ring-2 focus:ring-teal-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500" for="pkg-hours-{{ $section['key'] }}">Durasi (jam) *</label>
                    <input id="pkg-hours-{{ $section['key'] }}" type="number" name="duration_hours" min="1" max="168" required
                           value="{{ old('duration_hours', $isEditingThis ? $editing->duration_hours : '') }}"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-teal-400 focus:bg-white focus:ring-2 focus:ring-teal-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500" for="pkg-price-{{ $section['key'] }}">Harga (Rp) *</label>
                    <input id="pkg-price-{{ $section['key'] }}" type="number" name="price" min="0" step="1000" required
                           value="{{ old('price', $isEditingThis ? (float) $editing->price : '') }}"
                           class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm tabular-nums outline-none transition focus:border-teal-400 focus:bg-white focus:ring-2 focus:ring-teal-400/30">
                </div>
                <div>
                    <label class="text-xs font-semibold text-gray-500" for="pkg-active-{{ $section['key'] }}">Status</label>
                    <select id="pkg-active-{{ $section['key'] }}" name="is_active"
                            class="mt-1 w-full rounded-xl border border-gray-200 bg-gray-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-teal-400 focus:bg-white focus:ring-2 focus:ring-teal-400/30">
                        <option value="1" @selected(old('is_active', $isEditingThis ? (int) $editing->is_active : 1) == 1)>Aktif</option>
                        <option value="0" @selected(old('is_active', $isEditingThis ? (int) $editing->is_active : 1) == 0)>Nonaktif</option>
                    </select>
                </div>
                <div class="lg:col-span-6">
                    <button type="submit" class="w-full rounded-xl {{ $isEditingThis ? 'bg-amber-600 hover:bg-amber-700' : 'bg-teal-700 hover:bg-teal-800' }} py-2.5 text-sm font-bold text-white transition sm:w-auto sm:px-6">
                        {{ $isEditingThis ? 'Simpan Perubahan' : '➕ Tambah Paket' }}
                    </button>
                    @if($isEditingThis)
                        <a href="{{ route('admin.packages.index', ['type' => $section['key']]) }}"
                           class="ml-2 rounded-xl border border-gray-200 px-3 py-2.5 text-sm font-bold text-gray-500 transition hover:bg-gray-50">Batal</a>
                    @endif
                </div>
            </form>
        </section>
    @endforeach

    <p class="pb-2 text-center text-[10px] text-gray-400">
        Perubahan harga/durasi langsung dipakai checkout &amp; POS · paket nonaktif tidak ditawarkan · semua perubahan tercatat di Log Aktivitas
    </p>
</div>
@endsection