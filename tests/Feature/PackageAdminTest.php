<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\GlampingPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Paket',
            'email' => 'admin-paket-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Paket',
            'email' => 'kasir-paket-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    public function test_admin_page_lists_packages_and_crud_via_api_routes(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/packages')
            ->assertOk()
            ->assertSee('Manajemen Paket Glamping')
            ->assertSee('Paket Aula');

        $this->postJson('/api/admin/glamping-packages', [
            'code' => 'test_paket',
            'name' => 'Paket Test Owner',
            'duration_hours' => 12,
            'price' => 750000,
        ])->assertStatus(201);

        $package = GlampingPackage::where('code', 'test_paket')->firstOrFail();
        $this->assertSame(1, ActivityLog::where('event', 'glamping_package.created')->count());

        $this->putJson('/api/admin/glamping-packages/'.$package->id, [
            'name' => 'Paket Test Owner',
            'duration_hours' => 12,
            'price' => 800000,
        ])->assertStatus(200);
        $this->assertEquals(800000.0, (float) $package->fresh()->price);
        $this->assertSame(1, ActivityLog::where('event', 'glamping_package.updated')->count());

        $this->deleteJson('/api/admin/glamping-packages/'.$package->id)->assertStatus(200);
        $this->assertDatabaseMissing('glamping_packages', ['code' => 'test_paket']);
        $this->assertSame(1, ActivityLog::where('event', 'glamping_package.deleted')->count());
    }

    public function test_validation_rejects_bad_duration_and_price(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/api/admin/aula-packages', [
            'code' => 'paket_rusak',
            'name' => 'Paket Rusak',
            'duration_hours' => 999,
            'price' => -5,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('aula_packages', ['code' => 'paket_rusak']);
    }

    public function test_kasir_rejected(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/admin/packages')->assertRedirect();
        $this->postJson('/api/admin/glamping-packages', [
            'code' => 'x', 'name' => 'X', 'duration_hours' => 1, 'price' => 1,
        ])->assertForbidden();
    }
}
