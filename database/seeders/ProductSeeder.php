<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // Tiket masuk untuk pembelian kunjungan harian.
            ['name' => 'Tiket Masuk', 'category' => 'tiket_masuk', 'price' => 15000, 'type' => 'addon', 'stock' => 500],

            // WARUNG TEDUH - KASIR MAKANAN (Makanan)
            ['name' => 'Nasi Tegalan', 'category' => 'makanan', 'price' => 20000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Nasi Ayam Geprek', 'category' => 'makanan', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Nasi Bakar', 'category' => 'makanan', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Nasi Goreng', 'category' => 'makanan', 'price' => 12000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Nasi Putih', 'category' => 'makanan', 'price' => 5000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],

            // WARUNG TEDUH - KASIR MAKANAN (Snack)
            ['name' => 'Roti Maryam', 'category' => 'makanan', 'price' => 12000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Piscok', 'category' => 'makanan', 'price' => 8000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Lumpia', 'category' => 'makanan', 'price' => 8000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Siomay', 'category' => 'makanan', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Kentang Goreng', 'category' => 'makanan', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Sosis Bakar / Goreng', 'category' => 'makanan', 'price' => 12000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Tela Tela', 'category' => 'makanan', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Apem Kuah', 'category' => 'makanan', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Lupis', 'category' => 'makanan', 'price' => 6000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],

            // WARUNG TEDUH - KASIR MAKANAN (Minuman Warung)
            ['name' => 'Susu Soda', 'category' => 'minuman', 'price' => 10000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Joshua (Extra Joss dan Susu)', 'category' => 'minuman', 'price' => 8000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Susu Jahe', 'category' => 'minuman', 'price' => 8000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Susu (Hangat / Es)', 'category' => 'minuman', 'price' => 8000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Wedang Jahe', 'category' => 'minuman', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Sirup Bandung', 'category' => 'minuman', 'price' => 8000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Es / Wedang Jeruk', 'category' => 'minuman', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],
            ['name' => 'Teh (Hangat / Es)', 'category' => 'minuman', 'price' => 7000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => true],

            // TEDUH CAFE - KASIR UTAMA (Traditional Based)
            ['name' => 'Paket Kopi Jitu', 'category' => 'minuman', 'price' => 25000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],

            // TEDUH CAFE - KASIR UTAMA (Manual Brewing)
            ['name' => 'Pour Over (V60) Arabica', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Pour Over (V60) Robusta', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Vietnam Drip Arabica', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Vietnam Drip Robusta', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Moka Pot Coffee', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Rok Espresso', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],

            // TEDUH CAFE - KASIR UTAMA (Espresso Based)
            ['name' => 'Americano', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Cappucino', 'category' => 'minuman', 'price' => 20000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Latte', 'category' => 'minuman', 'price' => 20000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],

            // TEDUH CAFE - KASIR UTAMA (Indonesian Based)
            ['name' => 'Tubruk Arabica Coffee', 'category' => 'minuman', 'price' => 10000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Tubruk Robusta Coffee', 'category' => 'minuman', 'price' => 10000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Tubruk Arabica Milk', 'category' => 'minuman', 'price' => 10000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Tubruk Robusta Milk', 'category' => 'minuman', 'price' => 10000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Blend Coffee', 'category' => 'minuman', 'price' => 10000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],

            // TEDUH CAFE - KASIR UTAMA (Ice Coffee)
            ['name' => 'Palm Sugar Coffee Milk', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Hazelnut Coffee Milk', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Caramel Coffee Milk', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Chocolate Coffee Milk', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Vanila Coffee Milk', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Coffee Milk Arabica', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
            ['name' => 'Coffee Milk Robusta', 'category' => 'minuman', 'price' => 15000, 'type' => 'pos', 'stock' => 100, 'for_kasir_makanan' => false],
        ];

        foreach ($products as $product) {
            $seededProduct = Product::firstOrNew(['name' => $product['name']]);

            if ($seededProduct->exists) {
                $product['stock'] = $seededProduct->stock;
                $product['price'] = $seededProduct->price;
            }

            $seededProduct->fill($product)->save();
        }
    }
}
