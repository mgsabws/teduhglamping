<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUsersKontenTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Users',
            'email' => 'admin-users-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_users_page_offers_konten_tab_and_role_can_be_created(): void
    {
        $this->actingAs($this->admin());

        // Opsi role di form (statis Blade) + tab role di array Alpine (script).
        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('CMS saja (artikel & galeri)', false)
            ->assertSee("label: 'Konten (CMS)'", false);

        // Admin dapat membuat akun role konten via API (validasi role lengkap).
        $this->postJson('/api/admin/users', [
            'name' => 'Editor Baru',
            'email' => 'editor-baru-'.uniqid().'@simateduh.test',
            'password' => 'secret123',
            'role' => 'konten',
        ])->assertStatus(201);

        $this->assertSame(1, User::query()->where('role', User::ROLE_KONTEN)->count());
    }

    public function test_role_validation_rejects_unknown_role(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/api/admin/users', [
            'name' => 'Rusak',
            'email' => 'rusak-'.uniqid().'@simateduh.test',
            'password' => 'secret123',
            'role' => 'hacker',
        ])->assertStatus(422);
    }
}
