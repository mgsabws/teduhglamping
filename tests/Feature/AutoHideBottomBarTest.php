<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoHideBottomBarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bottom bar mobile (bottom-nav, dock, bar keranjang POS) ditandai
     * atribut data-autohide-bar — di-scroll turun bar tersembunyi, scroll
     * naik muncul kembali (gaya auto-hide bar Android).
     */
    public function test_public_pages_mark_bottom_bars_for_auto_hide(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-autohide-bar', false);
    }

    public function test_pos_and_checkin_pages_mark_bottom_bars_for_auto_hide(): void
    {
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);
        $checkin = User::factory()->create(['role' => User::ROLE_CHECKIN]);

        // Bar keranjang POS (fixed bottom) ditandai auto-hide.
        $this->actingAs($kasir)->get('/pos')
            ->assertOk()
            ->assertSee('data-autohide-bar', false);

        // Bottom-nav role check-in ditandai auto-hide.
        $this->actingAs($checkin)->get('/checkin')
            ->assertOk()
            ->assertSee('data-autohide-bar', false);
    }

    public function test_admin_and_cms_bottom_navs_marked_for_auto_hide(): void
    {
        $admin = User::create([
            'name' => 'Admin Autohide',
            'email' => 'admin-autohide-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $konten = User::create([
            'name' => 'Konten Autohide',
            'email' => 'konten-autohide-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KONTEN,
        ]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('data-autohide-bar', false)
            // Header sticky admin ikut auto-hide (sembunyi ke atas).
            ->assertSee('data-autohide-bar="top"', false);

        $this->actingAs($konten)->get('/cms')
            ->assertOk()
            ->assertSee('data-autohide-bar', false);
    }
}
