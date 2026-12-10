<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Jaminan konsistensi data artikel: setiap operasi tambah/edit/hapus/
 * publish langsung tercermin di SEMUA permukaan publik (index ter-cache,
 * detail, sitemap) — tidak ada data basi setelah mutasi.
 */
class ArticleLifecyclePublicSyncTest extends TestCase
{
    use RefreshDatabase;

    private function konten(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_KONTEN,
            'email' => 'konten-lifecycle-'.uniqid().'@simateduh.test',
        ]);
    }

    public function test_create_edit_and_delete_reflect_immediately_on_public(): void
    {
        $this->actingAs($this->konten());

        // ---- TAMBAH (publish langsung) --------------------------------
        $this->post('/cms/artikel', [
            'title' => 'Wisata Air Terjun Teduh',
            'body' => 'Isi awal artikel.',
            'is_published' => 1,
            'published_at' => now('Asia/Jakarta')->toDateString(),
        ])->assertRedirect();

        $article = Article::firstOrFail();

        // Konsumsi flash redirect (memuat judul) supaya assertion bersih.
        $this->get('/');

        $this->get('/')->assertOk()->assertSee('Wisata Air Terjun Teduh');
        $this->get('/artikel')->assertOk()->assertSee('Wisata Air Terjun Teduh');
        $this->get('/artikel/'.$article->slug)->assertOk()->assertSee('Isi awal artikel.');
        $this->get('/sitemap.xml')->assertOk()->assertSee($article->slug, false);

        // ---- EDIT (judul + isi) — publik harus berubah seketika --------
        $this->put('/cms/artikel/'.$article->id, [
            'title' => 'Wisata Air Terjun Teduh (Diperbarui)',
            'body' => 'Isi yang sudah diperbarui.',
            'is_published' => 1,
            'published_at' => $article->published_at->toDateString(),
        ])->assertRedirect();

        $article->refresh();

        // Konsumsi flash (memuat judul baru) — assertion di bawah membuktikan
        // index TER-CACHE benar-benar segar karena invalidasi versi.
        $this->get('/artikel');

        // Index (ter-cache) & detail & sitemap mengikuti data baru.
        $this->get('/artikel')->assertOk()
            ->assertSee('Wisata Air Terjun Teduh (Diperbarui)');
        $this->get('/artikel/'.$article->slug)->assertOk()->assertSee('Isi yang sudah diperbarui.');
        $this->get('/')->assertOk()->assertSee('Wisata Air Terjun Teduh (Diperbarui)');

        // ---- UNPUBLISH (jadi draf) — hilang dari publik, preview editor ada
        $this->put('/cms/artikel/'.$article->id, [
            'title' => 'Wisata Air Terjun Teduh (Diperbarui)',
            'body' => 'Isi yang sudah diperbarui.',
            'is_published' => 0,
        ])->assertRedirect();

        // Flash "tersimpan" memuat judul — konsumsi dulu, baru assertion.
        $this->get('/artikel');

        $this->get('/artikel')->assertOk()->assertDontSee('Diperbarui');
        $this->get('/artikel/'.$article->slug)->assertOk();          // konten masih preview
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($article->slug, false);

        Auth::guard()->forgetUser();
        $this->get('/artikel/'.$article->slug)->assertNotFound();     // guest: draf = 404

        // ---- DELETE — hilang dari SEMUA permukaan ----------------------
        $this->actingAs($this->konten());
        $this->delete('/cms/artikel/'.$article->id)->assertRedirect();

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
        $this->get('/artikel'); // konsumsi flash delete
        $this->get('/artikel')->assertOk()->assertDontSee('Diperbarui');
        $this->get('/')->assertOk()->assertDontSee('Diperbarui');
        $this->get('/artikel/'.$article->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($article->slug, false);
    }

    public function test_scheduled_article_hidden_until_date_then_visible(): void
    {
        $this->actingAs($this->konten());

        $future = now('Asia/Jakarta')->addDays(2)->toDateString();

        $this->post('/cms/artikel', [
            'title' => 'Artikel Terjadwal Jauh',
            'body' => 'Isi terjadwal.',
            'is_published' => 1,
            'published_at' => $future,
        ])->assertRedirect();

        $article = Article::firstOrFail();

        // Flash "tersimpan" memuat judul — konsumsi dulu, baru assertion.
        $this->get('/artikel');

        // Sebelum tanggal: tidak di index/detail publik/sitemap.
        $this->get('/artikel')->assertOk()->assertDontSee('Artikel Terjadwal Jauh');
        Auth::guard()->forgetUser();
        $this->get('/artikel/'.$article->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($article->slug, false);

        // Naikkan jam ke tanggal tayang (travel) — otomatis tayang tanpa command.
        $this->travelTo(now('Asia/Jakarta')->addDays(3));

        $this->get('/artikel')->assertOk()->assertSee('Artikel Terjadwal Jauh');
        $this->get('/artikel/'.$article->slug)->assertOk()->assertSee('Isi terjadwal.');
        $this->get('/sitemap.xml')->assertOk()->assertSee($article->slug, false);
    }
}
