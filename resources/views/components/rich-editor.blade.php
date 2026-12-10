@props([
    'name' => 'body',
    'value' => '',
    'id' => 'rich-editor',
    'placeholder' => 'Tulis artikel di sini — seperti menulis di Word…',
])

@php
    // Teks polos (artikel lama) ditampilkan dengan baris; HTML editor apa adanya.
    $editorHtml = str_contains((string) $value, '<') ? $value : nl2br(e($value));

    // Grup toolbar gaya Word. Tiap entri:
    // - tombol (default): cmd execCommand (+block untuk formatBlock)
    // - select: role (fontName/fontSize) + options
    // - color: role (foreColor/hiliteColor) + label + bar swatch
    $groups = [
        [
            ['cmd' => 'undo', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v2M3 10l4-4M3 10l4 4"/></svg>', 'title' => 'Urungkan'],
            ['cmd' => 'redo', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 10H11a5 5 0 00-5 5v2M21 10l-4-4M21 10l-4 4"/></svg>', 'title' => 'Ulangi'],
        ],
        [
            ['type' => 'select', 'role' => 'fontName', 'title' => 'Jenis huruf (font)', 'options' => [
                '' => 'Font',
                'Arial' => 'Arial',
                'Helvetica' => 'Helvetica',
                'Times New Roman' => 'Times New Roman',
                'Georgia' => 'Georgia',
                'Trebuchet MS' => 'Trebuchet MS',
                'Verdana' => 'Verdana',
                'Courier New' => 'Courier New',
                'Roboto' => 'Roboto',
                'Fraunces' => 'Fraunces',
            ]],
            ['type' => 'select', 'role' => 'fontSize', 'title' => 'Ukuran huruf (px)', 'options' => [
                '' => 'Ukuran',
                '12' => '12',
                '14' => '14',
                '16' => '16',
                '18' => '18',
                '20' => '20',
                '24' => '24',
                '28' => '28',
                '32' => '32',
            ]],
        ],
        [
            ['cmd' => 'formatBlock', 'block' => 'H2', 'label' => 'H2', 'title' => 'Judul bagian'],
            ['cmd' => 'formatBlock', 'block' => 'H3', 'label' => 'H3', 'title' => 'Subjudul'],
            ['cmd' => 'formatBlock', 'block' => 'BLOCKQUOTE', 'label' => '<svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M7.17 6C5.42 7.24 4.2 9.24 4.2 11.7c0 2.6 1.6 4.3 3.6 4.3 1.7 0 3-1.2 3-2.9 0-1.6-1.1-2.8-2.7-2.8-.3 0-.7.06-.8.1.2-1.1 1.4-2.3 2.6-2.9L7.17 6zm8.6 0c-1.75 1.24-2.97 3.24-2.97 5.7 0 2.6 1.6 4.3 3.6 4.3 1.7 0 3-1.2 3-2.9 0-1.6-1.1-2.8-2.7-2.8-.3 0-.7.06-.8.1.2-1.1 1.4-2.3 2.6-2.9L15.77 6z"/></svg>', 'title' => 'Kutipan'],
        ],
        [
            ['cmd' => 'bold', 'label' => '<span class="font-black">B</span>', 'title' => 'Tebal'],
            ['cmd' => 'italic', 'label' => '<span class="italic font-serif">I</span>', 'title' => 'Miring'],
            ['cmd' => 'underline', 'label' => '<span class="underline">U</span>', 'title' => 'Garis bawah'],
            ['cmd' => 'strikeThrough', 'label' => '<span class="line-through">S</span>', 'title' => 'Coret'],
            ['cmd' => 'superscript', 'label' => '<span class="text-[12px] font-semibold">x²</span>', 'title' => 'Pangkat (superscript)'],
            ['cmd' => 'subscript', 'label' => '<span class="text-[12px] font-semibold">x₂</span>', 'title' => 'Bawah (subscript)'],
            ['type' => 'color', 'role' => 'foreColor', 'title' => 'Warna teks', 'value' => '#1c1917',
             'label' => '<span class="text-[13px] font-black leading-none">A</span><span class="mt-0.5 h-1 w-5 rounded-sm" data-role="foreColor-bar" style="background:#1c1917"></span>'],
            ['type' => 'color', 'role' => 'hiliteColor', 'title' => 'Warna highlight', 'value' => '#fef08a',
             'label' => '<span class="text-[13px] font-black leading-none">A</span><span class="mt-0.5 h-1 w-5 rounded-sm" data-role="hiliteColor-bar" style="background:#fef08a"></span>'],
        ],
        [
            ['cmd' => 'insertUnorderedList', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg>', 'title' => 'Daftar titik'],
            ['cmd' => 'insertOrderedList', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M8 6h13M8 12h13M8 18h13M3 6h1v3M3 9h1.5M3 12.5h1.6L3 15h1.8M3.2 18.5h1.4"/></svg>', 'title' => 'Daftar angka'],
            ['cmd' => 'insertHorizontalRule', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 12h16"/></svg>', 'title' => 'Garis pemisah'],
        ],
        [
            ['cmd' => 'justifyLeft', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 10h10M4 14h16M4 18h10"/></svg>', 'title' => 'Rata kiri'],
            ['cmd' => 'justifyCenter', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M7 10h10M4 14h16M7 18h10"/></svg>', 'title' => 'Rata tengah'],
            ['cmd' => 'justifyRight', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M10 10h10M4 14h16M10 18h10"/></svg>', 'title' => 'Rata kanan'],
        ],
        [
            ['cmd' => 'createLink', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.68a4.5 4.5 0 011.23 4.5 4.5 4.5 0 01-3.12 3.12 4.5 4.5 0 01-4.5-1.23M10.8 13.2a4.5 4.5 0 01-1.23-4.5 4.5 4.5 0 013.12-3.12 4.5 4.5 0 014.5 1.23"/></svg>', 'title' => 'Sisipkan tautan'],
            ['cmd' => 'unlink', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.4 5.6a4.5 4.5 0 00-6.4 0L9.6 8m4.8 8l-2.4 2.4a4.5 4.5 0 01-6.4-6.4L8 9.6M4 4l16 16"/></svg>', 'title' => 'Lepas tautan'],
            ['cmd' => 'removeFormat', 'label' => '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V7a1 1 0 011-1h10a1 1 0 011 1v2M9 17h6M12 6v12M6 17h.01"/></svg>', 'title' => 'Bersihkan format'],
        ],
    ];
@endphp

<div data-rich-editor class="overflow-hidden rounded-lg border border-stone-300 bg-white transition focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20">
    <div class="flex flex-wrap items-center gap-0.5 border-b border-stone-200 bg-stone-50 px-2 py-1.5" role="toolbar" aria-label="Alat pemformatan teks">
        @foreach($groups as $groupIndex => $group)
            @if($groupIndex > 0)
                <span class="mx-1 h-5 w-px bg-stone-200" aria-hidden="true"></span>
            @endif
            @foreach($group as $control)
                @php $type = $control['type'] ?? 'button'; @endphp

                @if($type === 'select')
                    <select data-role="{{ $control['role'] }}" title="{{ $control['title'] }}" aria-label="{{ $control['title'] }}"
                            class="h-8 rounded-md border border-stone-200 bg-white px-1.5 text-[12px] font-semibold text-stone-600 outline-none transition hover:border-stone-300 focus:border-emerald-500">
                        @foreach($control['options'] as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                        @endforeach
                    </select>

                @elseif($type === 'color')
                    <label title="{{ $control['title'] }}" aria-label="{{ $control['title'] }}"
                           class="relative inline-flex h-8 cursor-pointer flex-col items-center justify-center gap-0 rounded-md px-1.5 text-stone-500 transition hover:bg-stone-200/70 hover:text-stone-800 active:scale-95">
                        {!! $control['label'] !!}
                        <input type="color" data-role="{{ $control['role'] }}" value="{{ $control['value'] }}"
                               class="absolute inset-0 h-full w-full cursor-pointer opacity-0" tabindex="-1">
                    </label>

                @else
                    <button type="button"
                            data-cmd="{{ $control['cmd'] }}"
                            @if(isset($control['block'])) data-block="{{ $control['block'] }}" @endif
                            title="{{ $control['title'] }}" aria-label="{{ $control['title'] }}"
                            class="rich-editor-btn inline-flex h-8 min-w-8 items-center justify-center rounded-md px-1.5 text-[13px] font-semibold text-stone-500 transition hover:bg-stone-200/70 hover:text-stone-800 active:scale-95">
                        {!! $control['label'] !!}
                    </button>
                @endif
            @endforeach
        @endforeach
    </div>

    <div id="{{ $id }}" class="rich-editor-surface min-h-72 px-4 py-3.5 text-sm leading-relaxed text-stone-700 outline-none sm:text-[15px]"
         contenteditable="true" role="textbox" aria-multiline="true" aria-label="Isi artikel"
         data-placeholder="{{ $placeholder }}" spellcheck="true">{!! $editorHtml !!}</div>

    {{-- HTML editor disinkronkan ke input ini saat submit — TANPA atribut
         required: input tersembunyi yang gagal validasi bikin browser
         memblokir submit tanpa pesan terlihat ("tidak bisa menyimpan").
         Penjaga isi = validasi server (RichTextSanitizer + banner error). --}}
    <input type="hidden" name="{{ $name }}" data-rich-output>
</div>