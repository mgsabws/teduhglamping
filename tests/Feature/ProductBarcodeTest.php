<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBarcodeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Barcode',
            'email' => 'admin-bc-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir Barcode',
            'email' => 'kasir-bc-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    public function test_admin_can_create_product_with_barcode(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/api/admin/products', [
            'name' => 'Kopi Sachet',
            'barcode' => '8991234567890',
            'category' => 'makanan',
            'price' => 10000,
            'stock' => 40,
        ])->assertStatus(201)->assertJsonPath('data.barcode', '8991234567890');
    }

    public function test_duplicate_barcode_is_rejected(): void
    {
        $this->actingAs($this->admin());

        Product::create([
            'name' => 'Teh Sachet',
            'barcode' => '8991111222233',
            'category' => 'makanan',
            'price' => 8000,
            'type' => 'pos',
            'stock' => 10,
        ]);

        $this->postJson('/api/admin/products', [
            'name' => 'Teh Sachet Palsu',
            'barcode' => '8991111222233',
            'category' => 'makanan',
            'price' => 8000,
            'stock' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('barcode');
    }

    public function test_update_keeps_own_barcode_and_rejects_others(): void
    {
        $this->actingAs($this->admin());

        $first = Product::create([
            'name' => 'Gula',
            'barcode' => '111',
            'category' => 'makanan',
            'price' => 8000,
            'type' => 'pos',
            'stock' => 10,
        ]);
        $second = Product::create([
            'name' => 'Salt',
            'barcode' => '222',
            'category' => 'makanan',
            'price' => 9000,
            'type' => 'pos',
            'stock' => 10,
        ]);

        // Barcode miliknya sendiri → boleh.
        $this->putJson("/api/admin/products/{$first->id}", ['barcode' => '111'])
            ->assertOk();

        // Barcode produk lain → ditolak.
        $this->putJson("/api/admin/products/{$first->id}", ['barcode' => '222'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('barcode');

        // Barcode dikosongkan → boleh.
        $this->putJson("/api/admin/products/{$second->id}", ['barcode' => null])
            ->assertOk();
        $this->assertNull($second->fresh()->barcode);
    }

    public function test_pos_product_endpoint_exposes_barcode(): void
    {
        Product::create([
            'name' => 'Air Mineral',
            'barcode' => '8999999000001',
            'category' => 'minuman',
            'price' => 5000,
            'type' => 'pos',
            'stock' => 100,
        ]);

        $this->actingAs($this->kasir());

        $this->getJson('/api/pos/products')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Air Mineral', 'barcode' => '8999999000001']);
    }
}