<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman publik CMS: /artikel (list editorial) & /artikel/{slug} (baca)
 * & /galeri (masonry + lightbox). Hanya konten terbit; terpisah dari
 * logika transaksi.
 */
class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(Article::CATEGORIES))],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Article::query()->live();

        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        if (! empty($validated['q'])) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $validated['q']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('title', 'like', $term)
                    ->orWhere('excerpt', 'like', $term)
                    ->orWhere('body', 'like', $term);
            });
        }

        $articles = $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('cms.articles.index', [
            'articles' => $articles,
            'featured' => $articles->first(),
            'rest' => $articles->skip(1)->values(),
            'q' => $validated['q'] ?? '',
            'category' => $validated['category'] ?? '',
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $article = Article::query()->where('slug', $slug)->firstOrFail();

        // Draf/jadwal: hanya admin & konten yang boleh preview sebelum tayang;
        // guest tetap 404 (konten belum publik).
        $role = $request->user()?->role;
        $canPreview = in_array($role, [User::ROLE_ADMIN, User::ROLE_KONTEN], true);

        abort_unless($article->isLive() || $canPreview, 404);

        $related = Article::query()
            ->live()
            ->whereKeyNot($article->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('cms.articles.show', compact('article', 'related'));
    }
}
