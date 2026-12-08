<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CmsDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'User '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-dash-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    public function test_dashboard_shows_stats_for_admin_and_konten(): void
    {
        Article::create(['title' => 'Terbit', 'slug' => 'terbit', 'body' => 'x', 'is_published' => true, 'published_at' => now('Asia/Jakarta')]);
        Article::create(['title' => 'Draf', 'slug' => 'draf', 'body' => 'x', 'is_published' => false]);
        GalleryItem::create(['image' => 'cms/gallery/x.jpg', 'is_published' => true]);

        foreach ([User::ROLE_ADMIN, User::ROLE_KONTEN] as $role) {
            $this->actingAs($this->user($role));

            $this->get('/cms')
                ->assertOk()
                ->assertSee('Dasbor CMS')
                ->assertSee('Artikel terbit')
                ->assertSee('Foto galeri');
        }
    }

    public function test_kasir_rejected_from_cms_dashboard(): void
    {
        $this->actingAs($this->user(User::ROLE_KASIR));

        $this->get('/cms')->assertRedirect();

        Auth::guard()->forgetUser();
        $this->get('/cms')->assertRedirect();
    }

    public function test_admin_dashboard_and_sidebar_link_cms(): void
    {
        // Route /admin di balik middleware two-factor — user uji wajib 2FA.
        $admin = User::create([
            'name' => 'Admin Dasbor',
            'email' => 'admin-dash-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('CMS Konten')       // grup sidebar admin
            ->assertSee('cms/artikel')      // href sidebar + dasbor
            ->assertSee('cms/galeri')
            ->assertSee('Tulis artikel');   // CTA dasbor
    }

    public function test_public_navbar_hides_status_and_keeps_cms_links(): void
    {
        $html = $this->get('/')->getContent();

        // Status disembunyikan dari navbar publik (atas & bottom-nav) sesuai
        // permintaan owner; halaman /status sendiri tetap hidup via tautan langsung.
        $this->assertStringNotContainsString('Status Pesanan', $html);
        $this->assertStringContainsString('>Artikel<', $html);
        $this->assertStringContainsString('>Galeri<', $html);
    }
}
