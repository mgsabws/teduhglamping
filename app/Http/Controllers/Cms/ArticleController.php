<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

        $page = max(1, (int) $request->integer('page', 1));

        // Cache payload ARRAY (JSON-safe) — bukan object paginator:
        // serialisasi object di database store terbukti rapuh (incomplete
        // object saat unserialize). Paginator dibangun segar per request.
        $payload = Cache::remember(
            'artikel-index-v'.(int) Cache::get('cms-articles-version', 0).'-'.md5($request->fullUrl()),
            60,
            function () use ($query, $page): array {
                $total = (clone $query)->count();
                $rows = $query
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->forPage($page, 9)
                    ->get()
                    ->map(fn (Article $article): array => $article->toArray())
                    ->all();

                return ['rows' => $rows, 'total' => $total];
            }
        );

        $articles = new \Illuminate\Pagination\LengthAwarePaginator(
            Article::hydrate($payload['rows']),
            $payload['total'],
            9,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('cms.articles.index', [
            'articles' => $articles,
            'featured' => $articles->first(),
            'rest' => $articles->skip(1)->values(),
            'q' => $validated['q'] ?? '',
            'category' => $validated['category'] ?? '',
            'seo' => [
                'type' => 'website',
                'title' => 'Cerita dari Teduh — Artikel & Catatan Wisata',
                'description' => 'Catatan perjalanan, tips berkemah di kaki Gunung Raung, dan kabar dari wisata alam BUMDes Wisata Teduh.',
                'url' => route('artikel.index', array_filter(['category' => $validated['category'] ?? null])),
            ],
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

        // Penghitung reads: hanya tayangan publik (preview draf admin/konten
        // tidak dihitung).
        if ($article->isLive() && ! $canPreview) {
            $article->increment('reads_count');
        }

        $article->load('images', 'user');

        // "Baca juga": prioritaskan kategori sama, lengkapi dengan terbaru
        // bila kurang dari 3.
        $related = collect();

        if ($article->category !== null) {
            $related = Article::query()
                ->live()
                ->where('category', $article->category)
                ->whereKeyNot($article->id)
                ->orderByDesc('published_at')
                ->limit(3)
                ->get();
        }

        if ($related->count() < 3) {
            $related = $related->concat(
                Article::query()
                    ->live()
                    ->whereKeyNot($article->id)
                    ->when($article->category !== null, fn ($q) => $q->where('category', '!=', $article->category))
                    ->orderByDesc('published_at')
                    ->limit(3 - $related->count())
                    ->get()
            );
        }

        // SEO per artikel: OG (kartu share WA/IG/FB) + JSON-LD Article.
        $description = $article->excerpt ?: mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($article->body))), 0, 160);
        $imageUrl = $article->cover_image !== null
            ? route('storage.fallback', ['path' => $article->cover_image], true)
            : null;
        $pageUrl = route('artikel.show', $article->slug, true);

        $seo = [
            'type' => 'article',
            'title' => $article->title,
            'description' => $description,
            'url' => $pageUrl,
        ];

        if ($imageUrl !== null) {
            $seo['image'] = $imageUrl;
        }

        $seo['jsonld'] = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $article->title,
            'description' => $description,
            'datePublished' => $article->published_at?->toDateString(),
            'author' => ['@type' => 'Person', 'name' => $article->user?->name ?? 'Tim BUMDes Wisata Teduh'],
            'mainEntityOfPage' => $pageUrl,
            'inLanguage' => 'id',
        ] + ($imageUrl !== null ? ['image' => $imageUrl] : []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return view('cms.articles.show', compact('article', 'related', 'seo'));
    }
}
