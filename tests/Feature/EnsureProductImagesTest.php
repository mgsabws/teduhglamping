<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EnsureProductImagesTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $generatedFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->generatedFiles as $file) {
            File::delete($file);
        }
        $this->generatedFiles = [];

        parent::tearDown();
    }

    private function trackFiles(): void
    {
        foreach (glob(storage_path('app/public/products/*.svg')) ?: [] as $file) {
            $this->generatedFiles[] = $file;
        }
    }

    private function product(string $name, string $category): Product
    {
        return Product::create([
            'name' => $name,
            'category' => $category,
            'price' => 15000,
            'type' => $category === 'tiket_masuk' ? 'addon' : 'pos',
            'stock' => 5,
        ]);
    }

    public function test_command_creates_images_for_all_categories_without_images(): void
    {
        $products = [
            $this->product('Nasi Bakar Uji', 'makanan'),
            $this->product('Kopi Susu Uji', 'minuman'),
            $this->product('Tiket Masuk Uji', 'tiket_masuk'),
        ];

        $this->artisan('products:ensure-images')->assertSuccessful();
        $this->trackFiles();

        foreach ($products as $product) {
            $image = Image::query()
                ->where('imageable_type', Product::class)
                ->where('imageable_id', $product->id)
                ->first();

            $this->assertNotNull($image, "Produk {$product->name} tanpa gambar");
            $this->assertSame(0, (int) $image->order);
            $this->assertSame($product->name, $image->alt);
            $this->assertFileExists(storage_path('app/public/'.$image->path));
        }

        $this->assertSame(3, Image::query()->count());
    }

    public function test_command_is_idempotent_and_skips_products_with_existing_images(): void
    {
        $product = $this->product('Lupis Uji', 'makanan');

        $this->artisan('products:ensure-images')->assertSuccessful();
        $this->trackFiles();
        $this->artisan('products:ensure-images')->assertSuccessful();

        $this->assertSame(1, Image::query()->where('imageable_id', $product->id)->count());
    }

    public function test_homepage_menu_cards_render_product_images_and_empty_states(): void
    {
        $product = $this->product('Siomay Uji', 'makanan');
        $this->artisan('products:ensure-images')->assertSuccessful();
        $this->trackFiles();

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/products/product-'.$product->id.'.svg', false)
            ->assertSee('Belum ada produk suvenir')
            ->assertSee('Belum ada produk UMKM');
    }
}
