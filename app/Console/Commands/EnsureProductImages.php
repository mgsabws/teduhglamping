<?php

namespace App\Console\Commands;

use App\Models\Image;
use App\Models\Product;
use Illuminate\Console\Command;

/**
 * Gambar produk untuk SEMUA kategori (makanan, minuman, souvenir, UMKM,
 * tiket) di halaman publik: produk yang belum punya gambar diberi SVG
 * bertema bergaya seed (gradien kategori + emoji + nama produk) sehingga
 * kartu menu homepage/POS tidak polosan ikon. Idempoten — produk yang
 * sudah punya gambar dilewati; admin tetap bisa mengganti dengan foto
 * asli lewat upload di halaman Produk.
 */
class EnsureProductImages extends Command
{
    protected $signature = 'products:ensure-images';

    protected $description = 'Buat gambar SVG bertema untuk produk yang belum memiliki gambar (idempoten)';

    /**
     * Tema gradien + deskripsi per kategori.
     *
     * @var array<string, array{from: string, to: string, desc: string}>
     */
    private const CATEGORY_THEMES = [
        'tiket_masuk' => ['from' => '#134e4a', 'to' => '#2dd4bf', 'desc' => 'Tiket masuk Wisata Teduh'],
        'makanan' => ['from' => '#065f46', 'to' => '#34d399', 'desc' => 'Masakan BUMDes Wisata Teduh'],
        'minuman' => ['from' => '#0c4a6e', 'to' => '#38bdf8', 'desc' => 'Minuman BUMDes Wisata Teduh'],
        'souvenir' => ['from' => '#4c1d95', 'to' => '#a855f7', 'desc' => 'Suvenir Wisata Teduh'],
        'produk_umkm' => ['from' => '#78350f', 'to' => '#f59e0b', 'desc' => 'Produk UMKM lokal'],
    ];

    /**
     * Emoji berdasarkan kata kunci nama produk (minuman dulu kopi-sentris,
     * makanan per jenis).
     *
     * @var array<int, array{0: string, 1: string}>
     */
    private const NAME_EMOJIS = [
        ['kopi', '☕'], ['coffee', '☕'], ['espresso', '☕'], ['latte', '☕'],
        ['cappu', '☕'], ['americano', '☕'], ['tubruk', '☕'], ['v60', '☕'],
        ['pour over', '☕'], ['moka', '☕'], ['blend', '☕'], ['rok', '☕'],
        ['palm sugar', '☕'], ['caramel', '☕'], ['hazelnut', '☕'], ['chocolate', '🍫'],
        ['teh', '🍵'], ['tea', '🍵'],
        ['susu', '🥛'], ['milk', '🥛'],
        ['joshua', '🥤'], ['joss', '🥤'], ['soda', '🥤'],
        ['jeruk', '🍊'], ['wedang', '🍊'], ['bandung', '🍹'],
        ['nasi', '🍚'], ['ayam', '🍗'], ['geprek', '🍗'],
        ['kentang', '🍟'], ['goreng', '🍳'], ['roti', '🥞'], ['maryam', '🥞'],
        ['siomay', '🥟'], ['lumpia', '🥟'], ['piscok', '🍫'],
        ['sosis', '🌭'], ['lupis', '🍡'], ['apem', '🍮'], ['tela', '🥮'],
    ];

    public function handle(): int
    {
        $created = 0;
        $skipped = 0;

        Product::query()->with('images')->orderBy('id')->chunkById(100, function ($products) use (&$created, &$skipped): void {
            foreach ($products as $product) {
                if ($product->images->isNotEmpty()) {
                    $skipped++;

                    continue;
                }

                $path = 'products/product-'.$product->id.'.svg';
                $this->writeSvg($product, $path);

                Image::create([
                    'imageable_type' => Product::class,
                    'imageable_id' => $product->id,
                    'path' => $path,
                    'order' => 0,
                    'alt' => $product->name,
                ]);

                $created++;
            }
        });

        $this->info("Gambar produk: {$created} dibuat, {$skipped} dilewati (sudah punya gambar).");

        return self::SUCCESS;
    }

    private function writeSvg(Product $product, string $path): void
    {
        $theme = self::CATEGORY_THEMES[$product->category] ?? ['from' => '#1f2937', 'to' => '#6b7280', 'desc' => 'Wisata Teduh'];

        $name = $product->name;
        $fontSize = mb_strlen($name) <= 20 ? 44 : (mb_strlen($name) <= 30 ? 36 : 28);
        $safeName = htmlspecialchars($name, ENT_XML1, 'UTF-8');
        $emoji = $this->emojiFor($product);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$theme['from']}"/>
      <stop offset="1" stop-color="{$theme['to']}"/>
    </linearGradient>
    <radialGradient id="r" cx="0.5" cy="0.35" r="0.8">
      <stop offset="0" stop-color="#ffffff" stop-opacity="0.25"/>
      <stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="800" height="600" fill="url(#g)"/>
  <rect width="800" height="600" fill="url(#r)"/>
  <text x="400" y="265" text-anchor="middle" dominant-baseline="middle" font-size="170">{$emoji}</text>
  <text x="400" y="440" text-anchor="middle" font-family="Georgia, serif" font-size="{$fontSize}" fill="#ffffff" font-weight="700">{$safeName}</text>
  <text x="400" y="500" text-anchor="middle" font-family="Helvetica, Arial" font-size="22" fill="#ffffff" opacity="0.92">{$theme['desc']}</text>
</svg>
SVG;

        $dir = storage_path('app/public/products');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($dir.'/product-'.$product->id.'.svg', $svg);
    }

    private function emojiFor(Product $product): string
    {
        if ($product->category === 'tiket_masuk') {
            return '🎟️';
        }

        if ($product->category === 'souvenir') {
            return '🎁';
        }

        if ($product->category === 'produk_umkm') {
            return '🛍️';
        }

        $name = mb_strtolower($product->name);
        foreach (self::NAME_EMOJIS as [$keyword, $emoji]) {
            if (str_contains($name, $keyword)) {
                return $emoji;
            }
        }

        return $product->category === 'makanan' ? '🍽️' : '🥤';
    }
}
