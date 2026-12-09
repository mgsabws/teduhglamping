<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CmsPublishNotifyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Notify',
            'email' => 'admin-notify-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_published_article_notified_once_via_telegram(): void
    {
        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.chat_id' => '123456']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200)]);

        $article = Article::create([
            'title' => 'Artikel Baru Tayang',
            'slug' => 'artikel-baru-tayang',
            'body' => 'Isi.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $this->artisan('cms:notify-published')->assertSuccessful();

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/sendMessage')
            && str_contains((string) $request['text'], 'Artikel Baru Tayang'));

        $this->assertNotNull($article->fresh()->published_notified_at);

        // Run kedua: tidak ada yang baru → tidak kirim lagi (anti-dobel).
        $this->artisan('cms:notify-published')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_index_cache_invalidated_when_article_changes(): void
    {
        Article::create([
            'title' => 'Judul Lama',
            'slug' => 'judul-lama',
            'body' => 'Isi.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
        ]);

        $key = 'artikel-index-v0-'.md5(url('/artikel'));

        $this->get('/artikel')->assertOk()->assertSee('Judul Lama');
        $this->assertTrue(Cache::has($key), 'halaman pertama ter-cache');

        // Edit judul → versi cache naik → halaman berikutnya segar tanpa
        // menunggu TTL 60 dtk.
        $article = Article::firstOrFail();
        $this->actingAs($this->admin());
        $this->put('/cms/artikel/'.$article->id, [
            'title' => 'Judul Baru',
            'body' => 'Isi.',
        ])->assertRedirect();

        $this->get('/artikel')->assertOk()->assertSee('Judul Baru');
    }
}
