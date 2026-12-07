<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningHoursTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Jam',
            'email' => 'admin-jam-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_defaults_served_without_configuration(): void
    {
        $this->assertSame(
            ['weekday' => '08.00 - 22.00', 'weekend' => '07.00 - 23.00'],
            Setting::openingHours(),
        );
    }

    public function test_admin_can_update_opening_hours(): void
    {
        $this->actingAs($this->admin());

        $response = $this->putJson('/api/admin/settings/opening-hours', [
            'weekday' => '07.00 - 21.00',
            'weekend' => '24 jam',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('opening_hours.weekday', '07.00 - 21.00');

        $this->assertSame('07.00 - 21.00', Setting::get('opening_hours_weekday'));
        $this->assertNotNull(ActivityLog::where('event', 'settings.opening_hours_updated')->first());
    }

    public function test_homepage_reflects_updated_hours(): void
    {
        Setting::set('opening_hours_weekday', '09.30 - 21.30');
        Setting::set('opening_hours_weekend', '08.00 - 23.30');

        $this->get('/')
            ->assertOk()
            ->assertSee('09.30 - 21.30')
            ->assertSee('08.00 - 23.30');
    }

    public function test_validation_requires_both_values(): void
    {
        $this->actingAs($this->admin());

        $this->putJson('/api/admin/settings/opening-hours', ['weekday' => '08.00 - 22.00'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('weekend');
    }

    public function test_kasir_cannot_update_opening_hours(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Jam',
            'email' => 'kasir-jam-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));

        $this->putJson('/api/admin/settings/opening-hours', ['weekday' => 'a', 'weekend' => 'b'])
            ->assertForbidden();
    }
}
