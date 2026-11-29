<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_rerunning_product_seeder_preserves_stock_and_price(): void
    {
        Product::create([
            'name' => 'Tiket Masuk',
            'category' => 'tiket_masuk',
            'price' => 20000,
            'type' => 'addon',
            'stock' => 7,
        ]);

        (new ProductSeeder)->run();

        $ticket = Product::where('name', 'Tiket Masuk')->firstOrFail();

        $this->assertSame(7, $ticket->stock);
        $this->assertSame('20000.00', $ticket->price);
        $this->assertSame('addon', $ticket->type);
    }
}
