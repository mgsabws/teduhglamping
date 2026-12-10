<?php

namespace App\Http\Controllers\Cms\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Image;
use App\Services\AuditLogger;
use App\Services\RichTextSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * CMS admin — artikel: daftar + form buat/edit + publish + hapus.
 * Terpisah dari logika transaksi (namespace Cms, tabel sendiri).
 */
class ArticleAdminController extends Controller
{
    public function index(Request $request): View
    {
        $articles = Article::query()->with('user:id,name')->orderByDesc('published_at')->orderByDesc('id')->get();

        $editing = null;
        if ($request->filled('edit')) {
            $editing = $articles->firstWhere('id', (int) $request->integer('edit'));
        }

        return view('cms.admin.articles.index', [
            'articles' => $articles,
            'editing' => $editing,
            'today' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateArticle($request);

        $cover = null;
        if ($request->hasFile('cover_image')) {
            $cover = $request->file('cover_image')->store('cms/articles', 'public');

            if ($cover === false) {
                return back()->withErrors(['cover_image' => 'Unggah cover gagal.'])->withInput();
            }
        }

        $article = Article::create([
            'title' => $validated['title'],
            'slug' => Article::generateUniqueSlug($validated['title']),
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $validated['body'],
            'category' => $validated['category'] ?? null,
            'cover_image' => $cover,
            'is_published' => (bool) ($validated['is_published'] ?? false),
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'published_at' => $this->resolvePublishedAt($validated, (bool) ($validated['is_published'] ?? false)),
            'user_id' => $request->user()?->id,
        ]);

        $this->storeArticleImages($article, $request);
        $this->bumpIndexCacheVersion();

        AuditLogger::log(
            'cms.article.created',
            'Artikel CMS dibuat: '.$article->title.($article->is_published ? ' (terbit)' : ' (draf)'),
            $article,
            ['title' => $article->title, 'slug' => $article->slug, 'is_published' => $article->is_published],
            $request
        );

        return redirect()->route('cms.articles.index')->with('success', 'Artikel "'.$article->title.'" tersimpan.');
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $validated = $this->validateArticle($request, $article);

        $before = ['title' => $article->title, 'is_published' => $article->is_published];

        $data = [
            'title' => $validated['title'],
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $validated['body'],
            'category' => $validated['category'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? false),
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'published_at' => $this->resolvePublishedAt($validated, (bool) ($validated['is_published'] ?? false), $article->published_at),
        ];

        // Slug tidak ikut berubah saat judul diedit (tautan publik stabil).

        if ($request->hasFile('cover_image')) {
            $newCover = $request->file('cover_image')->store('cms/articles', 'public');

            if ($newCover !== false) {
                if ($article->cover_image !== null) {
                    Storage::disk('public')->delete($article->cover_image);
                }

                $data['cover_image'] = $newCover;
            }
        }

        $article->update($data);

        // Foto tambahan: unggahan baru DITAMBAH ke daftar yang ada.
        $this->storeArticleImages($article, $request);
        $this->bumpIndexCacheVersion();

        AuditLogger::log(
            'cms.article.updated',
            'Artikel CMS diperbarui: '.$article->title,
            $article,
            ['before' => $before, 'after' => ['title' => $article->title, 'is_published' => $article->is_published]],
            $request
        );

        return redirect()->route('cms.articles.index')->with('success', 'Artikel "'.$article->title.'" diperbarui.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $snapshot = ['title' => $article->title, 'slug' => $article->slug];
        $article->deleteWithFile();
        $this->bumpIndexCacheVersion();

        AuditLogger::log(
            'cms.article.deleted',
            'Artikel CMS dihapus: '.$snapshot['title'],
            $article,
            $snapshot,
            $request
        );

        return redirect()->route('cms.articles.index')->with('success', 'Artikel "'.$snapshot['title'].'" dihapus.');
    }

    /**
     * Hapus satu foto tambahan artikel (cek ownership: hanya milik artikel
     * tersebut — anti IDOR seperti pola ImageController).
     */
    public function destroyImage(Request $request, Article $article, Image $image): RedirectResponse
    {
        if ($image->imageable_type !== Article::class || (int) $image->imageable_id !== (int) $article->id) {
            abort(404);
        }

        Storage::disk('public')->delete($image->path);
        $image->delete();

        AuditLogger::log(
            'cms.article_image.deleted',
            'Foto artikel dihapus: '.$article->title,
            $image,
            ['article_id' => $article->id, 'image_path' => $image->path],
            $request
        );

        return redirect()->route('cms.articles.index', ['edit' => $article->id])->with('success', 'Foto artikel dihapus.');
    }

    /**
     * Simpan foto tambahan (batch max 5) ke folder artikel — pola folder
     * sama dengan cover & galeri (disk public).
     */
    private function storeArticleImages(Article $article, Request $request): void
    {
        foreach ($request->file('images', []) as $file) {
            $path = $file->store('cms/articles/'.$article->id, 'public');

            if ($path === false) {
                continue;
            }

            $article->images()->create([
                'path' => $path,
                'alt' => $file->getClientOriginalName(),
                'order' => ((int) $article->images()->max('order')) + 1,
            ]);
        }
    }

    private function validateArticle(Request $request, ?Article $article = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(Article::CATEGORIES))],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_published' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ], [
            'body.required' => 'Isi artikel belum ditulis — ketik di editor "Isi artikel" di atas.',
            'category.in' => 'Kategori artikel tidak valid.',
            'images.max' => 'Foto tambahan maksimal 5 per artikel.',
            'images.*.image' => 'Foto tambahan harus berupa gambar (jpeg/png/jpg/webp).',
            'images.*.max' => 'Ukuran foto tambahan maksimal 5 MB.',
            'cover_image.image' => 'Cover harus berupa gambar (jpeg/png/jpg/webp).',
            'cover_image.max' => 'Ukuran cover maksimal 5 MB.',
        ]);

        // Badan dari editor WYSIWYG (gaya Word) → HTML tersanitasi whitelist
        // (RichTextSanitizer): tag/atribut berbahaya dibuang, teks polos lama
        // dinormalkan menjadi paragraf <p>.
        $validated['body'] = app(RichTextSanitizer::class)->clean((string) $validated['body']);

        return $validated;
    }

    /**
     * published_at: isi manual dipertahankan; publish tanpa tanggal = hari
     * ini; kembali jadi draf = tanggal dikosongkan.
     */
    private function resolvePublishedAt(array $validated, bool $published, ?Carbon $existing = null): ?Carbon
    {
        if (! $published) {
            return null;
        }

        if (! empty($validated['published_at'])) {
            return Carbon::parse($validated['published_at'], 'Asia/Jakarta');
        }

        return $existing ?? Carbon::now('Asia/Jakarta');
    }

    /**
     * Versi cache index dinaikkan setiap konten artikel berubah — kunci
     * cache lama otomatis yatim (TTL 60 dtk), halaman berikutnya segar
     * tanpa invalidasi pola yang tidak didukung semua store.
     */
    private function bumpIndexCacheVersion(): void
    {
        Cache::increment('cms-articles-version');
    }
}
