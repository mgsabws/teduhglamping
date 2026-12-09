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
