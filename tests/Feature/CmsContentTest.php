<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CmsContentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => 'User '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-content-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    private function article(string $slug, array $overrides = []): Article
    {
        return Article::create(array_merge([
            'title' => 'Judul '.ucfirst($slug),
            'slug' => $slug,
            'body' => 'Isi artikel cukup panjang.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ], $overrides));
    }

    public function test_category_filter_and_search_on_public_list(): void
    {
        $this->article('tips-a', ['title' => 'Tips Berkemah', 'category' => 'tips']);
        $this->article('berita-b', ['title' => 'Berita Desa', 'category' => 'berita']);

        $this->get('/artikel?category=tips')
            ->assertOk()
            ->assertSee('Tips Berkemah')
            ->assertDontSee('Berita Desa');

        $this->get('/artikel?q=berita')
            ->assertOk()
            ->assertSee('Berita Desa')
            ->assertDontSee('Tips Berkemah');

        // Chip kategori tampil di halaman.
        $this->get('/artikel')->assertOk()->assertSee('Semua')->assertSee('Destinasi');
    }

    public function test_scheduled_article_goes_live_automatically(): void
    {
        $this->article('terjadwal', ['published_at' => now('Asia/Jakarta')->addDays(5)]);

        // Belum tibanya jadwal → tidak tayang publik & teaser.
        $this->get('/artikel')->assertOk()->assertDontSee('Judul Terjadwal');
        $this->get('/')->assertOk()->assertDontSee('Judul Terjadwal');

        // Guest tidak bisa membuka slug-nya.
        $this->get('/artikel/terjadwal')->assertNotFound();

        // Role konten bisa preview dengan banner TERJADWAL.
        $this->actingAs($this->user(User::ROLE_KONTEN));
        $this->get('/artikel/terjadwal')
            ->assertOk()
            ->assertSee('Pratinjau')
            ->assertSee('TERJADWAL');

        // Tanggal tiba → tayang otomatis tanpa command/command baru.
        Carbon::setTestNow(now('Asia/Jakarta')->addDays(6));
        Auth::guard()->forgetUser();
        $this->get('/artikel')->assertOk()->assertSee('Judul Terjadwal');
    }

    public function test_draft_preview_forbidden_for_guests(): void
    {
        $this->article('draf-x', ['is_published' => false, 'published_at' => null]);

        $this->get('/artikel/draf-x')->assertNotFound();

        $this->actingAs($this->user(User::ROLE_KONTEN));
        $this->get('/artikel/draf-x')->assertOk()->assertSee('Pratinjau');

        $this->actingAs($this->user(User::ROLE_KASIR));
        $this->get('/artikel/draf-x')->assertNotFound();
    }

    public function test_reading_time_and_pagination(): void
    {
        for ($i = 0; $i < 9; $i++) {
            $this->article('isi-'.$i);
        }

        // Dibuat terakhir → terbaru → muncul di halaman 1 (kartu sorotan).
        $words = str_repeat('kata ', 400); // ~400 kata → 2 menit baca
        $this->article('panjang', ['body' => $words]);

        $response = $this->get('/artikel');
        $response->assertOk()->assertSee('2 mnt baca');

        // 10 artikel terbit → 9 per halaman + link halaman 2.
        $response->assertSee('page=2', false);
        $this->get('/artikel?page=2')->assertOk()->assertSee('Judul Isi-0');
    }

    public function test_admin_form_rejects_invalid_category(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN));

        $this->post('/cms/artikel', [
            'title' => 'Rusak',
            'body' => 'x',
            'category' => 'hack',
        ])->assertSessionHasErrors('category');
    }
}
