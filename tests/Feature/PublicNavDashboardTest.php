<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'Nav '.strtoupper($role).' '.uniqid(),
            'email' => $role.'-nav-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => $role,
        ]);
    }

    public function test_guests_do_not_see_dashboard_shortcut(): void
    {
        $this->get('/artikel')
            ->assertOk()
            ->assertDontSee('Dasbor Saya');
    }

    public function test_logged_in_roles_see_shortcut_to_their_dashboard(): void
    {
        $expected = [
            User::ROLE_ADMIN => '/admin',
            User::ROLE_KASIR => '/pos',
            User::ROLE_KASIR_MAKANAN => '/kasir-makanan',
            User::ROLE_CHECKIN => '/checkin',
            User::ROLE_KONTEN => '/cms',
        ];

        foreach ($expected as $role => $home) {
            $this->actingAs($this->user($role));

            $this->get('/artikel')
                ->assertOk()
                ->assertSee('Dasbor Saya')
                ->assertSee('href="'.$home.'"', false);
        }
    }

    public function test_dashboard_url_matches_rolehome_for_every_role(): void
    {
        // Satu sumber: dashboardUrl() dipakai roleHome (login) & navbar publik.
        foreach (['admin' => '/admin', 'kasir' => '/pos', 'kasir_makanan' => '/kasir-makanan', 'checkin' => '/checkin', 'konten' => '/cms'] as $role => $home) {
            $user = new User(['role' => $role]);
            $this->assertSame($home, $user->dashboardUrl());
        }
    }
}
