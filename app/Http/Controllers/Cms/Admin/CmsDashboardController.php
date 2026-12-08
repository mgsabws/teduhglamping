<?php

namespace App\Http\Controllers\Cms\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\GalleryItem;
use Illuminate\View\View;

/**
 * Dasbor pengelola CMS — ringkasan konten (artikel terbit/draf, jumlah
 * galeri, publikasi terbaru) + pintasan kelola. Role admin & konten.
 */
class CmsDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'articles_total' => Article::query()->count(),
            'articles_published' => Article::query()->where('is_published', true)->count(),
            'articles_draft' => Article::query()->where('is_published', false)->count(),
            'gallery_total' => GalleryItem::query()->count(),
        ];

        $latestArticles = Article::query()
            ->with('user:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $latestGallery = GalleryItem::query()
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('cms.admin.dashboard', compact('stats', 'latestArticles', 'latestGallery'));
    }
}
