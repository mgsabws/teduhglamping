<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class SouvenirUMKMSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // SOUVENIR - Oleh-oleh khas
            ['name' => 'Keripik Singkong', 'category' => 'souvenir', 'price' => 15000, 'type' => 'pos', 'stock' => 50, 'for_kasir_makanan' => false],
            ['name' => 'Keripik Tempe', 'category' => 'souvenir', 'price' => 15000, 'type' => 'pos', 'stock' => 50, 'for_kasir_makanan' => false],
            ['name' => 'Rempeyek Kacang', 'category' => 'souvenir', 'price' => 12000, 'type' => 'pos', 'stock' => 50, 'for_kasir_makanan' => false],
            ['name' => 'Dodol Green Bean', 'category' => 'souvenir', 'price' => 20000, 'type' => 'pos', 'stock' => 30, 'for_kasir_makanan' => false],
            ['name' => 'Wingko Babat', 'category' => 'souvenir', 'price' => 18000, 'type' => 'pos', 'stock' => 30, 'for_kasir_makanan' => false],
            ['name' => 'Lapis Legit', 'category' => 'souvenir', 'price' => 50000, 'type' => 'pos', 'stock' => 20, 'for_kasir_makanan' => false],
            ['name' => 'Kue Sus', 'category' => 'souvenir', 'price' => 25000, 'type' => 'pos', 'stock' => 30, 'for_kasir_makanan' => false],
            ['name' => 'Nastar', 'category' => 'souvenir', 'price' => 30000, 'type' => 'pos', 'stock' => 30, 'for_kasir_makanan' => false],

            // UMKM - Kerajinan lokal
            ['name' => 'Tas Anyam Bambu', 'category' => 'produk_umkm', 'price' => 75000, 'type' => 'pos', 'stock' => 15, 'for_kasir_makanan' => false],
            ['name' => 'Topi Anyam', 'category' => 'produk_umkm', 'price' => 35000, 'type' => 'pos', 'stock' => 20, 'for_kasir_makanan' => false],
            ['name' => 'Dompet Kulit', 'category' => 'produk_umkm', 'price' => 85000, 'type' => 'pos', 'stock' => 10, 'for_kasir_makanan' => false],
            ['name' => 'Gantungan Kunci Kayu', 'category' => 'produk_umkm', 'price' => 15000, 'type' => 'pos', 'stock' => 40, 'for_kasir_makanan' => false],
            ['name' => 'Miniatur Rumah Tradisional', 'category' => 'produk_umkm', 'price' => 45000, 'type' => 'pos', 'stock' => 15, 'for_kasir_makanan' => false],
            ['name' => 'Batik Motif Lokal', 'category' => 'produk_umkm', 'price' => 120000, 'type' => 'pos', 'stock' => 10, 'for_kasir_makanan' => false],
            ['name' => 'Selendang Tradisional', 'category' => 'produk_umkm', 'price' => 95000, 'type' => 'pos', 'stock' => 12, 'for_kasir_makanan' => false],
            ['name' => 'Peralatan Dapur Kayu', 'category' => 'produk_umkm', 'price' => 65000, 'type' => 'pos', 'stock' => 15, 'for_kasir_makanan' => false],

            // UMKM - Produk pertanian/perkebunan
            ['name' => 'Kopi Arabica Bubuk 250g', 'category' => 'produk_umkm', 'price' => 45000, 'type' => 'pos', 'stock' => 25, 'for_kasir_makanan' => false],
            ['name' => 'Kopi Robusta Bubuk 250g', 'category' => 'produk_umkm', 'price' => 35000, 'type' => 'pos', 'stock' => 25, 'for_kasir_makanan' => false],
            ['name' => 'Teh Hijau Organik 100g', 'category' => 'produk_umkm', 'price' => 28000, 'type' => 'pos', 'stock' => 30, 'for_kasir_makanan' => false],
            ['name' => 'Madu Murni 500ml', 'category' => 'produk_umkm', 'price' => 65000, 'type' => 'pos', 'stock' => 20, 'for_kasir_makanan' => false],
            ['name' => 'Gula Aren Cair 250ml', 'category' => 'produk_umkm', 'price' => 32000, 'type' => 'pos', 'stock' => 25, 'for_kasir_makanan' => false],
            ['name' => 'Rempah Dapur Paket', 'category' => 'produk_umkm', 'price' => 22000, 'type' => 'pos', 'stock' => 35, 'for_kasir_makanan' => false],

            // SUVENIR - Mainan & oleh-oleh anak
            ['name' => 'Gasing Tradisional', 'category' => 'souvenir', 'price' => 25000, 'type' => 'pos', 'stock' => 20, 'for_kasir_makanan' => false],
            ['name' => 'Congklak', 'category' => 'souvenir', 'price' => 35000, 'type' => 'pos', 'stock' => 15, 'for_kasir_makanan' => false],
            ['name' => 'Engklek Kartu', 'category' => 'souvenir', 'price' => 12000, 'type' => 'pos', 'stock' => 30, 'for_kasir_makanan' => false],
            ['name' => 'Boneka Karakter Lokal', 'category' => 'souvenir', 'price' => 40000, 'type' => 'pos', 'stock' => 18, 'for_kasir_makanan' => false],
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
