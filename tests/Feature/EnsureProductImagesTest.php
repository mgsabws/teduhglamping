<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Product;
use App\Models\User;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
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

    public function test_uploading_real_photo_removes_generated_placeholder(): void
    {
        $admin = User::create([
            'name' => 'Admin Gambar',
            'email' => 'admin-gambar-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);

        $product = $this->product('Nasi Uduk Uji', 'makanan');
        $this->artisan('products:ensure-images')->assertSuccessful();
        $this->trackFiles();
        $this->assertSame(1, Image::query()->where('imageable_id', $product->id)->count());

        $this->actingAs($admin)
            ->postJson('/api/admin/products/'.$product->id.'/images', [
                'images' => [UploadedFile::fake()->image('nasi-uduk.jpg', 800, 600)],
            ])
            ->assertStatus(201);

        // Placeholder SVG otomatis digantikan foto asli.
        $this->assertSame(1, Image::query()->where('imageable_id', $product->id)->count());
        $remaining = Image::query()->where('imageable_id', $product->id)->firstOrFail();
        $this->assertStringStartsWith('uploads/', $remaining->path);
        $this->assertFileDoesNotExist(storage_path('app/public/products/product-'.$product->id.'.svg'));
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

    public function test_failed_image_upload_restores_generated_placeholder(): void
    {
        $admin = User::create([
            'name' => 'Admin Rollback',
            'email' => 'admin-rollback-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
        $product = $this->product('Nasi Kembang Uji', 'makanan');
        $this->artisan('products:ensure-images')->assertSuccessful();

        $uploadDirectory = storage_path('app/public/uploads/images/products/'.$product->id.'/*');
        $uploadedBefore = glob($uploadDirectory) ?: [];
        sort($uploadedBefore);

        $placeholderPath = 'products/product-'.$product->id.'.svg';
        $absolutePlaceholder = storage_path('app/public/'.$placeholderPath);
        $this->generatedFiles[] = $absolutePlaceholder;

        // Listener sengaja menggagalkan penyisipan gambar ASLI untuk membuktikan
        // rollback mempertahankan placeholder. Event global WAJIB dilepas di finally
        // agar tidak bocor ke test/request lain dalam proses yang sama.
        $event = 'eloquent.created: '.Image::class;
        $listener = function (Image $image) use ($placeholderPath): void {
            if ($image->path !== $placeholderPath) {
                throw new \RuntimeException('Forced image insertion failure.');
            }
        };
        Event::listen($event, $listener);

        try {
            $this->actingAs($admin)
                ->postJson('/api/admin/products/'.$product->id.'/images', [
                    'images' => [UploadedFile::fake()->image('real-photo.jpg')],
                ])
                ->assertStatus(500);
        } finally {
            Event::forget($event, $listener);
        }

        $this->assertFileExists($absolutePlaceholder);
        $this->assertDatabaseHas('images', [
            'imageable_type' => Product::class,
            'imageable_id' => $product->id,
            'path' => $placeholderPath,
            'order' => 0,
        ]);
        $this->assertSame(
            1,
            Image::query()
                ->where('imageable_type', Product::class)
                ->where('imageable_id', $product->id)
                ->count(),
        );
        $uploadedAfter = glob($uploadDirectory) ?: [];
        sort($uploadedAfter);
        $this->assertSame($uploadedBefore, $uploadedAfter);
    }

    public function test_seed_svg_images_are_well_formed_xml(): void
    {
        $files = glob(database_path('seeders/images/*.svg')) ?: [];
        $this->assertNotEmpty($files);

        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            foreach ($files as $file) {
                $document = new DOMDocument;
                $contents = file_get_contents($file);

                $this->assertIsString($contents);
                $this->assertTrue(
                    $document->loadXML($contents),
                    'File SVG tidak valid: '.basename($file),
                );
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }
    }
}
