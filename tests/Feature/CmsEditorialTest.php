<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsEditorialTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'User '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-editorial-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    private function article(string $slug, array $overrides = []): Article
    {
        return Article::create(array_merge([
            'title' => 'Judul '.ucfirst($slug),
            'slug' => $slug,
            'body' => 'Isi cerita.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ], $overrides));
    }

    public function test_scheduled_publish_date_is_not_shifted_by_jakarta_offset(): void
    {
        $this->actingAs($this->user(User::ROLE_KONTEN));

        $this->post('/cms/artikel', [
            'title' => 'Artikel Terjadwal',
            'body' => 'Isi.',
            'is_published' => true,
            'published_at' => '2027-07-01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $article = Article::query()->where('title', 'Artikel Terjadwal')->firstOrFail();

        $this->assertSame('2027-07-01', $article->published_at->toDateString());
    }

    public function test_pinned_article_sorted_first(): void
    {
        $pinned = $this->article('lama', ['title' => 'Judul Lama Dipin', 'is_pinned' => true, 'published_at' => now('Asia/Jakarta')->subDays(5)]);
        $this->article('baru', ['title' => 'Judul Baru', 'published_at' => now('Asia/Jakarta')]);

        $html = $this->get('/artikel')->getContent();

        $this->assertLessThan(strpos($html, 'Judul Baru'), strpos($html, 'Judul Lama Dipin'));
        $this->assertStringContainsString('Unggulan', $html);
    }

    public function test_reads_count_increments_only_on_public_views(): void
    {
        $article = $this->article('baca');

        $this->get('/artikel/baca')->assertOk();
        $this->assertSame(1, $article->fresh()->reads_count);

        // Admin/konten preview TIDAK menambah hitungan.
        $this->actingAs($this->user(User::ROLE_ADMIN));
        $this->get('/artikel/baca')->assertOk();
        $this->assertSame(1, $article->fresh()->reads_count);

        // Draf: admin preview ok tanpa hitungan (guest 404 sudah teruji di
        // CmsContentTest).
        $draf = $this->article('draf-baca', ['is_published' => false, 'published_at' => null]);
        $this->get('/artikel/draf-baca')->assertOk();
        $this->assertSame(0, $draf->fresh()->reads_count);
    }

    public function test_related_prioritizes_same_category(): void
    {
        $this->article('utama', ['category' => 'tips', 'published_at' => now('Asia/Jakarta')->subDays(3)]);
        $this->article('sesama', ['title' => 'Judul Sesama Kategori', 'category' => 'tips', 'published_at' => now('Asia/Jakarta')->subDays(2)]);
        $this->article('lain', ['title' => 'Judul Kategori Lain', 'category' => 'berita', 'published_at' => now('Asia/Jakarta')->subDays(1)]);

        $html = $this->get('/artikel/utama')->getContent();

        $this->assertStringContainsString('Baca juga', $html);
        $this->assertLessThan(
            strpos($html, 'Judul Kategori Lain'),
            strpos($html, 'Judul Sesama Kategori')
        );
    }

    public function test_gallery_move_swaps_display_order(): void
    {
        $this->actingAs($this->user(User::ROLE_KONTEN));

        $a = GalleryItem::create(['image' => 'cms/gallery/a.jpg', 'caption' => 'Foto A', 'sort_order' => 1, 'is_published' => true]);
        $b = GalleryItem::create(['image' => 'cms/gallery/b.jpg', 'caption' => 'Foto B', 'sort_order' => 2, 'is_published' => true]);

        $this->put('/cms/galeri/'.$b->id.'/move', ['direction' => 'up'])->assertRedirect();

        $this->assertSame(1, $b->fresh()->sort_order);
        $this->assertSame(2, $a->fresh()->sort_order);

        $html = $this->get('/galeri')->getContent();
        $this->assertLessThan(strpos($html, 'Foto A'), strpos($html, 'Foto B'));
    }

    public function test_article_extra_images_upload_render_and_delete(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));
        Storage::fake('public');

        $this->post('/cms/artikel', [
            'title' => 'Artikel Foto',
            'body' => 'Isi.',
            'images' => [UploadedFile::fake()->image('satu.jpg'), UploadedFile::fake()->image('dua.jpg')],
        ])->assertRedirect();

        $article = Article::firstOrFail();
        $this->assertSame(2, $article->images()->count());

        $html = $this->get('/artikel/artikel-foto')->getContent();
        $this->assertStringContainsString('cms/articles/'.$article->id.'/', $html);

        $image = $article->images()->firstOrFail();
        $this->delete('/cms/artikel/'.$article->id.'/images/'.$image->id)->assertRedirect();
        $this->assertSame(1, $article->fresh()->images()->count());
        Storage::disk('public')->assertMissing($image->path);
    }
}
