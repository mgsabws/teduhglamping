<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PosHold;
use App\Models\PosTransaction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosDiscountHoldTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(string $prefix = 'kasir'): User
    {
        return User::create([
            'name' => 'Kasir '.ucfirst($prefix),
            'email' => $prefix.'-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_KASIR,
        ]);
    }

    private function product(int $stock = 20): Product
    {
        return Product::create([
            'name' => 'Kopi '.uniqid(),
            'category' => 'makanan',
            'price' => 20000,
            'type' => 'pos',
            'stock' => $stock,
        ]);
    }

    // ── Diskon ───────────────────────────────────────────────────────

    public function test_checkout_with_discount_reduces_total_and_audits(): void
    {
        $this->actingAs($this->kasir('diskon'));
        $product = $this->product();

        $response = $this->postJson('/api/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'discount' => 5000,
            'discount_reason' => 'Diskon member',
        ]);

        $response->assertStatus(201)->assertJsonPath('success', true);
        $this->assertSame(35000.0, (float) $response->json('transaction.total_amount'));
        $this->assertSame(5000.0, (float) $response->json('transaction.discount_amount'));

        $transaction = PosTransaction::latest('id')->first();
        $this->assertSame(35000.0, (float) $transaction->total_amount);
        $this->assertSame('Diskon member', $transaction->discount_reason);
        $this->assertSame(18, $product->fresh()->stock); // stok berkurang normal (qty 2)

        $log = ActivityLog::where('event', 'pos.checkout')->latest('id')->first();
        $this->assertSame(5000.0, (float) $log->properties['discount_amount']);
        $this->assertSame(40000.0, (float) $log->properties['subtotal']);
    }

    public function test_discount_without_reason_is_rejected_and_rolls_back(): void
    {
        $this->actingAs($this->kasir('tanpasonal'));
        $product = $this->product();

        $this->postJson('/api/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'discount' => 5000,
        ])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Alasan diskon'));

        // Rollback penuh: tidak ada transaksi & stok utuh.
        $this->assertDatabaseCount('pos_transactions', 0);
        $this->assertSame(20, $product->fresh()->stock);
    }

    public function test_discount_larger_than_subtotal_is_rejected_and_rolls_back(): void
    {
        $this->actingAs($this->kasir('lewat'));
        $product = $this->product();

        $this->postJson('/api/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'discount' => 25000,
            'discount_reason' => 'Coba-coba',
        ])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'melebihi subtotal'));

        $this->assertDatabaseCount('pos_transactions', 0);
        $this->assertSame(20, $product->fresh()->stock);
    }

    public function test_checkout_without_discount_stores_zero_discount(): void
    {
        $this->actingAs($this->kasir('normal'));
        $product = $this->product();

        $this->postJson('/api/pos/checkout', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201)->assertJsonPath('transaction.discount_amount', 0);
    }

    // ── Hold (pesanan ditahan) ───────────────────────────────────────

    public function test_kasir_can_hold_resume_and_delete_cart(): void
    {
        $this->actingAs($kasir = $this->kasir('hold'));
        $product = $this->product();

        $items = [['key' => 'p-'.$product->id, 'id' => $product->id, 'name' => $product->name, 'qty' => 2, 'kind' => 'product']];

        $this->postJson('/api/pos/holds', ['items' => $items, 'note' => '2 item · 10:15'])
            ->assertStatus(201);

        $index = $this->getJson('/api/pos/holds')->assertOk();
        $this->assertCount(1, $index->json('holds'));
        $this->assertSame('2 item · 10:15', $index->json('holds.0.note'));
        $this->assertSame(1, $index->json('holds.0.item_count'));

        $holdId = $index->json('holds.0.id');
        $this->deleteJson("/api/pos/holds/{$holdId}")->assertOk();
        $this->assertCount(0, $this->getJson('/api/pos/holds')->json('holds'));
    }

    public function test_holds_are_private_per_kasir(): void
    {
        $this->actingAs($this->kasir('pemilik'));
        $this->postJson('/api/pos/holds', ['items' => [['id' => 1, 'qty' => 1]]])->assertStatus(201);

        $this->actingAs($this->kasir('lain'));
        $this->assertCount(0, $this->getJson('/api/pos/holds')->json('holds'));
        $this->deleteJson('/api/pos/holds/1')->assertNotFound();
        $this->assertSame(1, PosHold::count());
    }

    public function test_old_holds_are_pruned_lazily(): void
    {
        $this->actingAs($kasir = $this->kasir('prune'));
        $this->postJson('/api/pos/holds', ['items' => [['id' => 1, 'qty' => 1]]])->assertStatus(201);

        DB::table('pos_holds')
            ->where('user_id', $kasir->id)
            ->update(['created_at' => now()->subHours(25)]);

        $this->assertCount(0, $this->getJson('/api/pos/holds')->json('holds'));
        $this->assertSame(0, PosHold::count());
    }

    public function test_hold_requires_items(): void
    {
        $this->actingAs($this->kasir('kosong'));

        $this->postJson('/api/pos/holds', ['items' => []])->assertStatus(422);
        $this->postJson('/api/pos/holds', [])->assertStatus(422);
    }
}
