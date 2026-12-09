<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Product;
use Illuminate\Http\Response;

/**
 * sitemap.xml — halaman publik utama + artikel terbit + produk, dengan
 * lastmod relevan. Ringan (query kecil), tanpa cache agar konten baru
 * langsung terindeks.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        $push = function (string $loc, ?string $lastmod = null) use (&$urls): void {
            $urls[] = $lastmod
                ? "<url><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod></url>"
                : "<url><loc>{$loc}</loc></url>";
        };

        $push(url('/'));
        $push(url('/artikel'));
        $push(url('/galeri'));
        $push(url('/checkout'));

        foreach (Article::query()->live()->orderBy('published_at')->get(['slug', 'published_at', 'updated_at']) as $article) {
            $push(route('artikel.show', $article->slug, true), ($article->published_at ?? $article->updated_at)?->toIso8601String());
        }

        foreach (Product::query()->orderBy('id')->get(['id', 'updated_at']) as $product) {
            $push(route('product.show', $product, true), $product->updated_at?->toIso8601String());
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode("\n", array_filter($urls))."\n"
            .'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
