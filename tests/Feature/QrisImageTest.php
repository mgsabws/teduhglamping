<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrisImageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin QRIS',
            'email' => 'admin-qris-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir QRIS',
            'email' => 'kasir-qris-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    public function test_admin_can_upload_qris_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $response = $this->post('/api/admin/settings/qris', [
            'qris' => UploadedFile::fake()->image('qris.png', 400, 400),
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('url'));

        $path = Setting::get('qris_image_path');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_replaces_old_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/api/admin/settings/qris', ['qris' => UploadedFile::fake()->image('qris1.png', 300, 300)])->assertOk();
        $oldPath = Setting::get('qris_image_path');

        $this->post('/api/admin/settings/qris', ['qris' => UploadedFile::fake()->image('qris2.png', 300, 300)])->assertOk();
        $newPath = Setting::get('qris_image_path');

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_admin_can_delete_qris_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/api/admin/settings/qris', ['qris' => UploadedFile::fake()->image('qris.png', 300, 300)])->assertOk();
        $path = Setting::get('qris_image_path');

        $this->deleteJson('/api/admin/settings/qris')->assertOk();

        $this->assertNull(Setting::get('qris_image_path'));
        Storage::disk('public')->assertMissing($path);

        $this->deleteJson('/api/admin/settings/qris')->assertNotFound();
    }

    public function test_non_image_file_is_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/api/admin/settings/qris', [
            'qris' => UploadedFile::fake()->create('qris.txt', 10, 'text/plain'),
        ])->assertStatus(422);

        $this->assertNull(Setting::get('qris_image_path'));
    }

    public function test_kasir_cannot_manage_qris_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->kasir());

        // Role middleware → 403 untuk request JSON (bukan redirect HTML).
        $this->post('/api/admin/settings/qris', ['qris' => UploadedFile::fake()->image('qris.png', 300, 300)], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_pos_qris_endpoint_exposes_url_to_cashiers(): void
    {
        Storage::fake('public');

        // Belum ada gambar → url null.
        $this->actingAs($this->kasir());
        $this->getJson('/api/pos/qris')->assertOk()->assertJsonPath('url', null);

        // Admin unggah → kasir melihat URL.
        $this->actingAs($this->admin());
        $upload = $this->post('/api/admin/settings/qris', ['qris' => UploadedFile::fake()->image('qris.png', 300, 300)]);

        $this->actingAs($this->kasir());
        $this->getJson('/api/pos/qris')->assertOk()->assertJsonPath('url', $upload->json('url'));
    }
}
