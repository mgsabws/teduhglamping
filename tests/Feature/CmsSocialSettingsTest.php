<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsSocialSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $role.'-social-'.uniqid().'@simateduh.test',
        ]);
    }

    public function test_cms_roles_can_open_social_settings_page(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_KONTEN] as $role) {
            $this->actingAs($this->user($role));

            $this->get('/cms/pengaturan')
                ->assertOk()
                ->assertSee('Pengaturan Media Sosial')
                ->assertSee('Simpan tautan');

            auth()->logout();
        }
    }

    public function test_non_cms_role_rejected_from_social_settings(): void
    {
        $this->actingAs($this->user('user'));

        $this->get('/cms/pengaturan')->assertRedirect();
    }

    public function test_saving_normalizes_usernames_and_rejects_foreign_hosts(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        // Nama akun singkat → URL platform resmi (IG tanpa @, TikTok dengan @).
        $this->actingAs($admin)->put('/cms/pengaturan', [
            'instagram' => 'teduhglamping',
            'tiktok' => '@teduhglamping',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('https://www.instagram.com/teduhglamping', Setting::get('social_instagram_url'));
        $this->assertSame('https://www.tiktok.com/@teduhglamping', Setting::get('social_tiktok_url'));

        // Host di luar platform ditolak (anti dead-link / phishing).
        $this->actingAs($admin)->from('/cms/pengaturan')->put('/cms/pengaturan', [
            'instagram' => 'https://facebook.com/pencurian',
            'tiktok' => '',
        ])->assertRedirect('/cms/pengaturan')->assertSessionHasErrors('instagram');

        $this->assertSame('https://www.instagram.com/teduhglamping', Setting::get('social_instagram_url'));

        // URL resmi penuh diterima; mengosongkan = menyembunyikan.
        $this->actingAs($admin)->put('/cms/pengaturan', [
            'instagram' => 'https://www.instagram.com/teduh.official',
            'tiktok' => '',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('https://www.instagram.com/teduh.official', Setting::get('social_instagram_url'));
        $this->assertNull(Setting::get('social_tiktok_url'));
    }

    public function test_embed_urls_validated_and_saved(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        // URL postingan IG (/p/) & video TikTok valid → tersimpan.
        $this->actingAs($admin)->put('/cms/pengaturan', [
            'instagram_embed' => 'https://www.instagram.com/p/Cx1AbCdEfGh/',
            'tiktok_embed' => 'https://www.tiktok.com/@teduhglamping/video/7123456789012345678',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('https://www.instagram.com/p/Cx1AbCdEfGh/', Setting::get('social_instagram_embed_url'));
        $this->assertSame('https://www.tiktok.com/@teduhglamping/video/7123456789012345678', Setting::get('social_tiktok_embed_url'));

        // URL profil (bukan postingan) & host asing → ditolak per-field.
        $this->actingAs($admin)->from('/cms/pengaturan')->put('/cms/pengaturan', [
            'instagram_embed' => 'https://www.instagram.com/teduhglamping',
            'tiktok_embed' => 'https://vt.tiktok.com/abc',
        ])->assertRedirect('/cms/pengaturan')
            ->assertSessionHasErrors(['instagram_embed', 'tiktok_embed']);
    }

    public function test_home_renders_official_embeds_when_set(): void
    {
        Setting::set('social_instagram_url', 'https://www.instagram.com/teduhglamping');
        Setting::set('social_tiktok_url', 'https://www.tiktok.com/@teduhglamping');
        Setting::set('social_instagram_embed_url', 'https://www.instagram.com/p/Cx1AbCdEfGh/');
        Setting::set('social_tiktok_embed_url', 'https://www.tiktok.com/@teduhglamping/video/7123456789012345678');

        $this->get('/')
            ->assertOk()
            ->assertSee('Jejak Teduh di Sosial Media')
            // Widget resmi: blockquote IG + embed.js + iframe TikTok v2.
            ->assertSee('instagram-media', false)
            ->assertSee('instagram.com/embed.js', false)
            ->assertSee('tiktok.com/embed/v2/7123456789012345678', false);
    }

    public function test_home_social_section_absent_when_nothing_set(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Jejak Teduh di Sosial Media')
            ->assertDontSee('instagram.com/embed.js', false);
    }

    public function test_footer_and_home_show_social_links_when_set(): void
    {
        Setting::set('social_instagram_url', 'https://www.instagram.com/teduhglamping');
        Setting::set('social_tiktok_url', 'https://www.tiktok.com/@teduhglamping');

        $this->get('/')
            ->assertOk()
            ->assertSee('https://www.instagram.com/teduhglamping', false)
            ->assertSee('https://www.tiktok.com/@teduhglamping', false)
            ->assertSee('Media Sosial');

        // Belum diisi → tidak ada kartu/tombol sosial (tanpa dead link).
        Setting::set('social_instagram_url', null);
        Setting::set('social_tiktok_url', null);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Media Sosial')
            ->assertDontSee('teduhglamping');
    }
}
