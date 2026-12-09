<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_show_carries_og_tags_and_jsonld(): void
    {
        Article::create([
            'title' => 'Judul Uji SEO',
            'slug' => 'judul-uji-seo',
            'excerpt' => 'Ringkasan untuk kartu share.',
            'body' => 'Isi cerita.',
            'cover_image' => 'cms/articles/cover-uji.svg',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $html = $this->get('/artikel/judul-uji-seo')->getContent();

        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('property="og:type" content="article"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('/storage/cms/articles/cover-uji.svg', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('"@type":"Article"', str_replace(' ', '', $html));
    }

    public function test_article_without_cover_omits_og_image(): void
    {
        Article::create([
            'title' => 'Tanpa Cover',
            'slug' => 'tanpa-cover',
            'body' => 'Isi.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $html = $this->get('/artikel/tanpa-cover')->getContent();

        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringNotContainsString('property="og:image"', $html);
    }

    public function test_sitemap_lists_home_articles_and_products(): void
    {
        Article::create([
            'title' => 'Terbit Sitemap',
            'slug' => 'terbit-sitemap',
            'body' => 'Isi.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);
        Product::create(['name' => 'Kopi Sachet', 'category' => 'makanan', 'price' => 10000, 'type' => 'pos', 'stock' => 10]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $content);
        $this->assertStringContainsString('/artikel/terbit-sitemap', $content);
        $this->assertStringContainsString('/produk/', $content);
        $this->assertStringContainsString('<loc>', $content);
    }

    public function test_pages_without_seo_fall_back_to_default_description(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringNotContainsString('property="og:title"', $html);
    }
}
