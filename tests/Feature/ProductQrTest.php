<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductQrTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin QR',
            'email' => 'admin-qr-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function product(string $category = 'produk_umkm'): Product
    {
        return Product::create([
            'name' => 'Paket Souvenir '.uniqid(),
            'category' => $category,
            'price' => 75000,
            'type' => 'pos',
            'stock' => 8,
        ]);
    }

    public function test_admin_can_fetch_product_qr_png(): void
    {
        $product = $this->product();

        $response = $this->actingAs($this->admin())->get('/api/admin/products/'.$product->id.'/qr');

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Magic bytes PNG (signature 8 byte pertama) — bukan error HTML.
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($response->getContent(), 0, 8));
    }

    public function test_non_admin_cannot_fetch_product_qr(): void
    {
        $product = $this->product();

        $kasir = User::create([
            'name' => 'Kasir QR',
            'email' => 'kasir-qr-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);

        // Alur browser (tag <img>): plain GET → redirect; JSON → 403.
        $this->actingAs($kasir)->get('/api/admin/products/'.$product->id.'/qr')->assertRedirect();
        $this->actingAs($kasir)->getJson('/api/admin/products/'.$product->id.'/qr')->assertForbidden();
    }

    public function test_public_product_page_is_reachable_without_login(): void
    {
        $product = $this->product();

        $this->get('/produk/'.$product->id)
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Produk UMKM')
            ->assertSee('Beli / Tanya via WhatsApp');
    }

    public function test_public_product_page_404_for_unknown_product(): void
    {
        $this->get('/produk/999999')->assertNotFound();
    }

    public function test_public_product_page_shows_out_of_stock_state(): void
    {
        $product = $this->product('souvenir');
        $product->update(['stock' => 0]);

        $this->get('/produk/'.$product->id)
            ->assertOk()
            ->assertSee('Stok habis')
            ->assertSee('Suvenir');
    }
}
