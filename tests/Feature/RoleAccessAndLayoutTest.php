<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_checkout_is_public_and_uses_the_public_layout(): void
    {
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('data-layout="public"', false);
    }

    public function test_each_staff_role_is_redirected_to_its_own_workspace_after_login(): void
    {
        $password = 'password';
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => $password]);
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR, 'password' => $password]);
        $checkin = User::factory()->create(['role' => User::ROLE_CHECKIN, 'password' => $password]);

        $this->withSession(['_token' => 'test-token'])->post('/login', ['_token' => 'test-token', 'email' => $admin->email, 'password' => $password])
            ->assertRedirect('/admin');
        $this->withSession(['_token' => 'test-token'])->post('/logout', ['_token' => 'test-token']);

        $this->withSession(['_token' => 'test-token'])->post('/login', ['_token' => 'test-token', 'email' => $kasir->email, 'password' => $password])
            ->assertRedirect('/pos');
        $this->withSession(['_token' => 'test-token'])->post('/logout', ['_token' => 'test-token']);

        $this->withSession(['_token' => 'test-token'])->post('/login', ['_token' => 'test-token', 'email' => $checkin->email, 'password' => $password])
            ->assertRedirect('/checkin');
    }

    public function test_staff_workspaces_reject_users_with_a_different_role(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kasir = User::factory()->create(['role' => User::ROLE_KASIR]);
        $checkin = User::factory()->create(['role' => User::ROLE_CHECKIN]);

        $this->actingAs($kasir)->get('/admin')->assertRedirect('/');
        $this->actingAs($checkin)->get('/pos')->assertRedirect('/');
        $this->actingAs($admin)->get('/checkin')->assertRedirect('/');
    }

    public function test_staff_pos_uses_app_shell_without_guest_chrome(): void
    {
        $kasir = User::create([
            'name' => 'Kasir POS',
            'email' => 'kasir-pos-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);

        // Halaman kasir: shell aplikasi TANPA chrome tamu (staff mode) —
        // marker navbar publik 'Status Pesanan' tak muncul; NAVBAR + FOOTER
        // STAFF bersama hadir (Workspace Kasir = footer staff).
        $this->actingAs($kasir)
            ->get('/pos')
            ->assertOk()
            ->assertDontSee('Status Pesanan')
            ->assertSee('Workspace Kasir')
            ->assertSee('Navigasi staff')
            ->assertSee('Riwayat'); // tab navbar staff = navigasi tunggal (header POS sudah dedup)

        // Halaman publik: chrome tamu tetap ada (footer 'Cek Status' + CTA),
        // tapi label 'Status Pesanan' DISEMBUNYIKAN dari navbar publik atas
        // permintaan owner — halaman /status tetap hidup via tautan langsung.
        $this->get('/')
            ->assertOk()
            ->assertSee('Cek Status')
            ->assertDontSee('Status Pesanan');

        // Halaman riwayat kasir juga staff mode + shell staff.
        $this->actingAs($kasir)
            ->get('/riwayat')
            ->assertOk()
            ->assertDontSee('Status Pesanan')
            ->assertSee('Workspace Kasir');

        // Persiapan kini staff mode juga (tanpa chrome tamu).
        $this->actingAs($kasir)
            ->get('/persiapan')
            ->assertOk()
            ->assertDontSee('Status Pesanan')
            ->assertSee('Workspace Kasir');
    }

    public function test_admin_layout_has_android_style_mobile_bottom_nav(): void
    {
        $admin = User::create([
            'name' => 'Admin Nav',
            'email' => 'admin-nav-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Menu utama mobile', false)   // nav bottom aria-label
            ->assertSee('Lainnya')                     // tombol buka drawer sidebar
            ->assertSee('Kas')                         // item kas harian
            ->assertSee('pb-24 lg:pb-8', false);       // padding konten di atas nav
    }

    public function test_admin_sidebar_uses_collapsible_group_component(): void
    {
        $admin = User::create([
            'name' => 'Admin Sidebar',
            'email' => 'admin-sb-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Utama')
            ->assertSee('Manajemen')
            ->assertSee('Sistem')
            ->assertSee('toggleNavGroup', false)   // komponen lipat admin-nav-group
            ->assertSee('navGroups', false);       // state persist localStorage
    }
}
