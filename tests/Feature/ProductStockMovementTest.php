<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductStockMovementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Stok',
            'email' => 'admin-stok-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function product(int $stock = 5): Product
    {
        return Product::create([
            'name' => 'Kopi '.uniqid(),
            'category' => 'makanan',
            'price' => 15000,
            'type' => 'pos',
            'stock' => $stock,
        ]);
    }

    public function test_admin_restock_increases_stock_and_records_movement(): void
    {
        $this->actingAs($admin = $this->admin());
        $product = $this->product(5);

        $response = $this->postJson("/api/admin/products/{$product->id}/restock", [
            'quantity' => 10,
            'note' => 'Pengiriman pasar pagi',
        ]);

        $response->assertOk()->assertJsonPath('stock', 15);
        $this->assertSame(15, $product->fresh()->stock);

        $movement = StockMovement::latest('id')->first();
        $this->assertNotNull($movement);
        $this->assertSame(StockMovement::DIRECTION_IN, $movement->direction);
        $this->assertSame(10, $movement->quantity);
        $this->assertSame('Pengiriman pasar pagi', $movement->note);
        $this->assertSame($admin->id, $movement->user_id);

        $this->assertNotNull(ActivityLog::where('event', 'product.restocked')->first());
    }

    public function test_restock_quantity_validation(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product();

        $this->postJson("/api/admin/products/{$product->id}/restock", ['quantity' => 0])->assertStatus(422);
        $this->postJson("/api/admin/products/{$product->id}/restock", ['quantity' => 20000])->assertStatus(422);
        $this->postJson("/api/admin/products/{$product->id}/restock", [])->assertStatus(422);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_kasir_cannot_restock(): void
    {
        $this->actingAs(User::create([
            'name' => 'Kasir Stok',
            'email' => 'kasir-stok-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]));
        $product = $this->product();

        $this->postJson("/api/admin/products/{$product->id}/restock", ['quantity' => 5])
            ->assertForbidden();
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_stock_editor_adjustment_records_movement(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(5);

        $this->patchJson("/api/admin/products/{$product->id}/stock", ['stock' => 9])->assertOk();

        $movement = StockMovement::latest('id')->first();
        $this->assertNotNull($movement);
        $this->assertSame(StockMovement::DIRECTION_ADJUST, $movement->direction);
        $this->assertSame(4, $movement->quantity);
        $this->assertStringContainsString('+4', (string) $movement->note);
    }

    public function test_movements_endpoint_lists_newest_first(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(2);

        $this->postJson("/api/admin/products/{$product->id}/restock", ['quantity' => 3])->assertOk();
        $this->patchJson("/api/admin/products/{$product->id}/stock", ['stock' => 1])->assertOk();

        $response = $this->getJson("/api/admin/products/{$product->id}/movements");

        $response->assertOk();
        $movements = $response->json('movements');
        $this->assertCount(2, $movements);
        // Terbaru dulu: adjust (stok 2→1) di atas restock.
        $this->assertSame('adjust', $movements[0]['direction']);
        $this->assertSame('in', $movements[1]['direction']);
        $this->assertSame('Admin Stok', $movements[0]['user_name']);
    }
}