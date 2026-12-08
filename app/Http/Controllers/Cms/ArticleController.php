<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\View\View;

/**
 * Halaman publik CMS: /artikel (list editorial) & /artikel/{slug} (baca)
 * & /galeri (masonry + lightbox). Hanya konten terbit; terpisah dari
 * logika transaksi.
 */
class ArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return view('cms.articles.index', [
            'articles' => $articles,
            'featured' => $articles->first(),
            'rest' => $articles->skip(1)->values(),
        ]);
    }

    public function show(string $slug): View
    {
        $article = Article::query()
            ->where('is_published', true)
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Article::query()
            ->where('is_published', true)
            ->whereKeyNot($article->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('cms.articles.show', compact('article', 'related'));
    }
}
