<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBarcodeGenerateTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Barcode Gen',
            'email' => 'admin-bgen-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function makeProduct(): Product
    {
        return Product::create([
            'name' => 'Kopi Jar '.uniqid(),
            'category' => 'makanan',
            'price' => 25000,
            'type' => 'pos',
            'stock' => 12,
        ]);
    }

    private function assertValidEan13(string $code): void
    {
        $this->assertMatchesRegularExpression('/^\d{13}$/', $code);
        $this->assertSame('8999', substr($code, 0, 4));

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $code[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        $this->assertSame((int) $code[12], (10 - $sum % 10) % 10, 'Digit check EAN-13 salah');
    }

    public function test_admin_can_generate_deterministic_ean13_barcode(): void
    {
        $this->actingAs($this->admin());
        $product = $this->makeProduct();

        $response = $this->postJson("/api/admin/products/{$product->id}/barcode");

        $response->assertOk();
        $this->assertValidEan13($response->json('barcode'));

        // Deterministik: prefiks 8999 + id 8 digit ternol.
        $this->assertStringContainsString(str_pad((string) $product->id, 8, '0', STR_PAD_LEFT), $response->json('barcode'));

        $this->assertSame($response->json('barcode'), $product->fresh()->barcode);
        $this->assertNotNull(ActivityLog::where('event', 'product.barcode_generated')->first());
    }

    public function test_generation_falls_back_when_code_collides_with_other_product(): void
    {
        $this->actingAs($this->admin());
        $product = $this->makeProduct();

        // Produk lain "mencuri" barcode yang akan digenerate untuk produk ini.
        $expected = '8999'.str_pad((string) $product->id, 8, '0', STR_PAD_LEFT);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $expected[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        $colliding = $expected.(string) ((10 - $sum % 10) % 10);

        Product::create([
            'name' => 'Penyita Barcode',
            'barcode' => $colliding,
            'category' => 'makanan',
            'price' => 1000,
            'type' => 'pos',
            'stock' => 1,
        ]);

        $response = $this->postJson("/api/admin/products/{$product->id}/barcode");

        $response->assertOk();
        $generated = $response->json('barcode');
        $this->assertValidEan13($generated);
        $this->assertNotSame($colliding, $generated);
        $this->assertNotSame($generated, Product::where('name', 'Penyita Barcode')->value('barcode'));
    }

    public function test_kasir_cannot_generate_barcode(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir BGen',
            'email' => 'kasir-bgen-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));

        $product = $this->makeProduct();

        $this->postJson("/api/admin/products/{$product->id}/barcode")->assertForbidden();
    }
}
