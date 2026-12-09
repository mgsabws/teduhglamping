<?php

namespace App\Http\Controllers\Cms\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CMS admin — galeri gambar destinasi: unggah batch + caption opsional +
 * hapus. Terpisah dari logika transaksi (namespace Cms, tabel sendiri).
 */
class GalleryAdminController extends Controller
{
    public function index(): View
    {
        $items = GalleryItem::query()->with('user:id,name')->orderBy('sort_order')->orderBy('id')->get();

        return view('cms.admin.gallery.index', [
            'items' => $items,
            'nextSort' => ((int) GalleryItem::query()->max('sort_order')) + 1,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:255'],
        ], [
            'images.required' => 'Pilih minimal satu foto.',
            'images.*.image' => 'File galeri harus berupa gambar (jpeg/png/jpg/webp).',
            'images.*.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $sort = (int) GalleryItem::query()->max('sort_order') + 1;
        $uploaded = 0;

        foreach ($request->file('images') as $file) {
            $path = $file->store('cms/gallery', 'public');

            if ($path === false) {
                continue;
            }

            GalleryItem::create([
                'image' => $path,
                'caption' => $validated['caption'] ?? null,
                'sort_order' => $sort++,
                'is_published' => true,
                'user_id' => $request->user()?->id,
            ]);

            $uploaded++;
        }

        AuditLogger::log(
            'cms.gallery.uploaded',
            $uploaded.' foto galeri CMS diunggah'.(($validated['caption'] ?? null) ? ' (caption: '.$validated['caption'].')' : ''),
            null,
            ['uploaded' => $uploaded, 'caption' => $validated['caption'] ?? null],
            $request
        );

        return redirect()->route('cms.gallery.index')->with('success', $uploaded.' foto galeri terunggah.');
    }

    public function update(Request $request, GalleryItem $galleryItem): RedirectResponse
    {
        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ], [
            'caption.max' => 'Caption maksimal 255 karakter.',
        ]);

        $before = ['caption' => $galleryItem->caption, 'is_published' => $galleryItem->is_published];

        $galleryItem->update([
            'caption' => $validated['caption'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? false),
        ]);

        AuditLogger::log(
            'cms.gallery.updated',
            'Foto galeri CMS diperbarui: '.($galleryItem->caption ?: basename($galleryItem->image)),
            $galleryItem,
            ['before' => $before, 'after' => ['caption' => $galleryItem->caption, 'is_published' => $galleryItem->is_published]],
            $request
        );

        return redirect()->route('cms.gallery.index')->with('success', 'Foto galeri diperbarui.');
    }

    /**
     * Urutkan galeri: tukar sort_order dengan tetangga tampilan (naik/turun).
     */
    public function move(Request $request, GalleryItem $galleryItem): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $neighbor = $validated['direction'] === 'up'
            ? GalleryItem::query()->where('sort_order', '<', $galleryItem->sort_order)->orderByDesc('sort_order')->first()
            : GalleryItem::query()->where('sort_order', '>', $galleryItem->sort_order)->orderBy('sort_order')->first();

        if ($neighbor !== null) {
            $currentSort = $galleryItem->sort_order;
            $galleryItem->update(['sort_order' => $neighbor->sort_order]);
            $neighbor->update(['sort_order' => $currentSort]);

            AuditLogger::log(
                'cms.gallery.moved',
                'Urutan galeri '.($validated['direction'] === 'up' ? 'naik' : 'turun').': '.($galleryItem->caption ?: basename($galleryItem->image)),
                $galleryItem,
                ['sort_order' => $galleryItem->sort_order],
                $request
            );
        }

        return redirect()->route('cms.gallery.index');
    }

    public function destroy(Request $request, GalleryItem $galleryItem): RedirectResponse
    {
        $snapshot = ['image' => $galleryItem->image, 'caption' => $galleryItem->caption];
        $galleryItem->deleteWithFile();

        AuditLogger::log(
            'cms.gallery.deleted',
            'Foto galeri CMS dihapus: '.($snapshot['caption'] ?? basename($snapshot['image'])),
            $galleryItem,
            $snapshot,
            $request
        );

        return redirect()->route('cms.gallery.index')->with('success', 'Foto galeri dihapus.');
    }
}
