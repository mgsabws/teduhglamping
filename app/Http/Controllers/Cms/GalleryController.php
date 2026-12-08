<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use Illuminate\View\View;

/**
 * Halaman publik galeri destinasi — masonry foto terbit + lightbox.
 */
class GalleryController extends Controller
{
    public function index(): View
    {
        $items = GalleryItem::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('cms.gallery.index', compact('items'));
    }
}
