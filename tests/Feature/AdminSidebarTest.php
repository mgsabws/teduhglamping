<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSidebarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Sidebar',
            'email' => 'admin-sidebar-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_admin_sidebar_has_lte_style_group_and_badge(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/verification')->assertOk();

        // Header grup bergaya AdminLTE (uppercase + tracking) & badge verifikasi.
        $response->assertSee('uppercase tracking-[0.14em]', false)
            ->assertSee('border-l border-white/10 pl-2', false)
            ->assertSee('title="Pembayaran menunggu verifikasi"', false)
            ->assertSee('x-text="count"', false)
            ->assertSee('hoverExpand', false)
            ->assertSee('get mini()', false);
    }
}
