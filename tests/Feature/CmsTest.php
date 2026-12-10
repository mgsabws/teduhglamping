<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'User '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-cms-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    public function test_public_article_pages_show_published_only(): void
    {
        Article::create([
            'title' => 'Tips Berkemah',
            'slug' => 'tips-berkemah',
            'excerpt' => 'Bawa jaket hangat.',
            'body' => "Paragraf satu.\n\nParagraf dua dengan api unggun.",
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        Article::create([
            'title' => 'Draf Rahasia',
            'slug' => 'draf-rahasia',
            'body' => 'Belum tayang.',
            'is_published' => false,
        ]);

        $this->get('/artikel')
            ->assertOk()
            ->assertSee('Tips Berkemah')
            ->assertDontSee('Draf Rahasia');

        $this->get('/artikel/tips-berkemah')
            ->assertOk()
            ->assertSee('Tips Berkemah')
            ->assertSee('Paragraf dua dengan api unggun.');

        $this->get('/artikel/draf-rahasia')->assertNotFound();
    }

    public function test_public_gallery_shows_published_items_only(): void
    {
        GalleryItem::create(['image' => 'cms/gallery/a.jpg', 'caption' => 'Sendang Teduh', 'is_published' => true]);
        GalleryItem::create(['image' => 'cms/gallery/b.jpg', 'caption' => 'Foto rahasia', 'is_published' => false]);

        $this->get('/galeri')
            ->assertOk()
            ->assertSee('Sendang Teduh')
            ->assertDontSee('Foto rahasia');
    }

    public function test_konten_role_manages_articles_and_gallery(): void
    {
        $this->actingAs($this->user(User::ROLE_KONTEN));

        $this->get('/cms/artikel')->assertOk()->assertSee('Tulis artikel baru');
        $this->get('/cms/galeri')->assertOk()->assertSee('Unggah foto galeri');

        // Buat artikel → draf + slug otomatis dari judul.
        $this->post('/cms/artikel', [
            'title' => 'Cerita Desa',
            'body' => 'Isi cerita.',
        ])->assertRedirect(route('cms.articles.index'));

        $article = Article::firstOrFail();
        $this->assertSame('cerita-desa', $article->slug);
        $this->assertFalse($article->is_published);

        // Judul sama → slug unik kedua.
        $this->post('/cms/artikel', ['title' => 'Cerita Desa', 'body' => 'Isi lain.'])->assertRedirect();
        $this->assertSame('cerita-desa-2', Article::latest('id')->firstOrFail()->slug);

        // Publish.
        $this->put('/cms/artikel/'.$article->id, [
            'title' => 'Cerita Desa',
            'body' => 'Isi cerita.',
            'is_published' => '1',
            'published_at' => now('Asia/Jakarta')->toDateString(),
        ])->assertRedirect();
        $this->assertTrue($article->fresh()->is_published);
        $this->assertNotNull($article->fresh()->published_at);

        // Galeri: unggah batch + caption.
        Storage::fake('public');
        $this->post('/cms/galeri', [
            'images' => [UploadedFile::fake()->image('sendang.jpg'), UploadedFile::fake()->image('cafe.jpg')],
            'caption' => 'Suasana senja',
        ])->assertRedirect(route('cms.gallery.index'));

        $this->assertSame(2, GalleryItem::query()->count());
        $this->assertSame('Suasana senja', GalleryItem::latest('id')->firstOrFail()->caption);

        // Hapus artikel → baris hilang + audit.
        $this->delete('/cms/artikel/'.$article->id)->assertRedirect();
        $this->assertSame(1, Article::query()->count());
        $this->assertSame(1, ActivityLog::where('event', 'cms.article.deleted')->count());
    }

    public function test_kasir_and_guest_rejected_from_cms(): void
    {
        $this->actingAs($this->user(User::ROLE_KASIR));
        $this->get('/cms/artikel')->assertRedirect();
        $this->post('/cms/artikel', ['title' => 'Jacem', 'body' => 'x'])->assertRedirect();

        Auth::guard()->forgetUser();
        $this->get('/cms/artikel')->assertRedirect();
        $this->get('/cms/galeri')->assertRedirect();
    }

    public function test_gallery_item_edit_caption_and_publish_toggle(): void
    {
        $this->actingAs($this->user(User::ROLE_KONTEN));

        $item = GalleryItem::create(['image' => 'cms/gallery/e.jpg', 'caption' => 'Caption lama', 'is_published' => true]);

        $this->put('/cms/galeri/'.$item->id, ['caption' => 'Caption baru', 'is_published' => '1'])
            ->assertRedirect(route('cms.gallery.index'));
        $this->assertSame('Caption baru', $item->fresh()->caption);

        // Toggle tayang off → hilang dari galeri publik.
        $this->put('/cms/galeri/'.$item->id, ['caption' => 'Caption baru'])->assertRedirect();
        $this->assertFalse($item->fresh()->is_published);
        $this->get('/galeri')->assertOk()->assertDontSee('Caption baru');

        // Dua PUT (edit caption + toggle tayang) → dua event audit.
        $this->assertSame(2, ActivityLog::where('event', 'cms.gallery.updated')->count());
    }

    public function test_homepage_teaser_shows_latest_published_article(): void
    {
        Article::create([
            'title' => 'Kabar Teduh Terbit',
            'slug' => 'kabar-teduh-terbit',
            'body' => 'Isi.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kabar Teduh Terbit')
            ->assertSee('Cerita dari Teduh');
    }

    public function test_homepage_shows_max_five_latest_articles_and_older_list(): void
    {
        // 12 artikel tayang — tanggal berbeda agar urutan deterministik.
        foreach (range(1, 12) as $i) {
            Article::create([
                'title' => "Artikel {$i} Teduh",
                'slug' => 'artikel-'.$i.'-teduh',
                'body' => 'Isi.',
                'is_published' => true,
                'published_at' => now('Asia/Jakarta')->subDays(12 - $i),
            ]);
        }

        $response = $this->get('/');

        // Paling atas: terbaru (#12) featured; teaser maksimal 5.
        $response->assertOk()->assertSee('Artikel 12 Teduh');
        $response->assertViewHas('latestArticles', fn ($articles): bool => $articles->count() === 5);

        // Di bawah: daftar "Artikel lain" (#7-#3); yang lebih lama tak tampil.
        $response->assertSee('Artikel lain');
        $response->assertSee('Artikel 7 Teduh');
        $response->assertDontSee('Artikel 2 Teduh');
    }
}
