<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Concerns\PresentsImages;
use App\Http\Controllers\Concerns\SanitizesCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\ProductStockRequest;
use App\Http\Requests\Api\Admin\ProductStoreRequest;
use App\Http\Requests\Api\Admin\ProductUpdateRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    use PresentsImages;
    use SanitizesCsv;

    public function index(Request $request): JsonResponse
    {
        $query = Product::query();

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $products = $query->orderBy('name')->with(['images', 'addons.product'])->withCount(['addons', 'posDetails'])->get();

        return response()->json([
            'data' => $products->map(fn (Product $product): array => $this->withImages($product))->values(),
        ]);
    }

    public function store(ProductStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (empty($data['type'])) {
            $data['type'] = ($data['category'] === 'tiket_masuk') ? 'addon' : 'pos';
        }

        $product = Product::create($data);
        $product->load('images');

        AuditLogger::log('product.created', 'Produk dibuat: '.$product->name, $product, [
            'product' => $product->only(['id', 'name', 'category', 'price', 'weekend_price', 'type', 'stock']),
        ], $request, null, $product->name);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $this->withImages($product),
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load('images');

        return response()->json([
            'data' => $this->withImages($product),
        ]);
    }

    public function update(ProductUpdateRequest $request, Product $product): JsonResponse
    {
        $before = $product->only(['id', 'name', 'category', 'price', 'weekend_price', 'type', 'stock', 'for_kasir_makanan']);
        $product->update($request->validated());

        AuditLogger::log('product.updated', 'Produk diperbarui: '.$product->name, $product, [
            'before' => $before,
            'after' => $product->fresh()->only(['id', 'name', 'category', 'price', 'weekend_price', 'type', 'stock', 'for_kasir_makanan']),
        ], $request, null, $product->name);

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => $this->withImages($product->fresh('images')),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        // Produk yang sudah tercatat di reservasi/POS tidak boleh dihapus
        // agar riwayat transaksi dan laporan tetap utuh (FK restrictOnDelete).
        if ($product->addons()->exists() || $product->posDetails()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Produk ini punya riwayat transaksi dan tidak dapat dihapus. Gunakan Edit untuk mengubah nama, harga, atau stoknya.',
            ], 409);
        }

        $snapshot = $product->only(['id', 'name', 'category', 'price', 'type', 'stock']);
        $product->delete();

        AuditLogger::log('product.deleted', 'Produk dihapus: '.$snapshot['name'], null, [
            'deleted_product' => $snapshot,
        ], request(), null, $snapshot['name']);

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);
    }

    public function stock(ProductStockRequest $request, Product $product): JsonResponse
    {
        $before = (int) $product->stock;
        $product->update(['stock' => $request->validated('stock')]);
        $after = (int) $product->stock;

        // Jejak mutasi: koreksi editor stok absolut dicatat sebagai 'adjust'.
        if ($before !== $after) {
            $delta = $after - $before;
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()?->id,
                'direction' => StockMovement::DIRECTION_ADJUST,
                'quantity' => abs($delta),
                'note' => 'Koreksi editor stok (delta '.($delta > 0 ? '+' : '−').abs($delta).')',
            ]);
        }

        AuditLogger::log('product.stock_updated', 'Stok produk diperbarui: '.$product->name, $product, [
            'product_id' => $product->id,
            'name' => $product->name,
            'stock_from' => $before,
            'stock_to' => $after,
        ], $request, null, $product->name);

        return response()->json([
            'message' => 'Product stock updated successfully',
            'data' => $this->withImages($product->fresh('images')),
        ]);
    }

    /**
     * Restock produk: tambah stok + catat mutasi 'in' secara atomik
     * (lock baris produk agar paralel dengan penjualan tidak saling hilang).
     */
    public function restock(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.min' => 'Jumlah restock minimal 1.',
            'quantity.max' => 'Jumlah restock maksimal 10.000 per transaksi.',
        ]);

        $result = DB::transaction(function () use ($request, $product, $validated): array {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $quantity = (int) $validated['quantity'];

            $locked->increment('stock', $quantity);

            $movement = StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $request->user()?->id,
                'direction' => StockMovement::DIRECTION_IN,
                'quantity' => $quantity,
                'note' => $validated['note'] ?? null,
            ]);

            return ['stock' => (int) $locked->fresh()->stock, 'movement_id' => $movement->id];
        });

        AuditLogger::log(
            'product.restocked',
            'Restock produk: '.$product->name.' (+'.$validated['quantity'].', stok menjadi '.$result['stock'].')',
            $product,
            [
                'product_id' => $product->id,
                'quantity' => (int) $validated['quantity'],
                'stock_after' => $result['stock'],
                'note' => $validated['note'] ?? null,
            ],
            $request,
            null,
            $product->name
        );

        return response()->json([
            'message' => 'Restock tercatat: +'.$validated['quantity'].' '.$product->name.' (stok now '.$result['stock'].')',
            'stock' => $result['stock'],
        ]);
    }

    /**
     * QR code produk (PNG stream) — encode URL halaman publik /produk/{id}:
     * label UMKM/suvenir siap cetak; dipindai kamera HP (info produk + beli
     * via WhatsApp) atau scanner POS (masuk keranjang). Deterministik dari
     * URL — digenerate on-the-fly, tanpa file tersimpan. Opsi sama dengan
     * QR e-ticket (ETicketWhatsappService).
     */
    public function qr(Product $product): Response
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 6,
            'outputBase64' => false,
            'eccLevel' => 'M',
        ]);

        $png = (new QRCode($options))->render(url('/produk/'.$product->id));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="qr-produk-'.$product->id.'.png"',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Riwayat mutasi stok sebuah produk (terbaru dulu).
     */
    public function movements(Request $request, Product $product): JsonResponse
    {
        $movements = $product->stockMovements()
            ->with('user:id,name')
            ->limit(30)
            ->get();

        return response()->json([
            'movements' => $movements->map(fn (StockMovement $m): array => [
                'id' => $m->id,
                'direction' => $m->direction,
                'quantity' => $m->quantity,
                'note' => $m->note,
                'user_name' => $m->user?->name,
                'created_at' => $m->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * Buat barcode EAN-13 otomatis untuk produk (prefiks 8999 — Article
     * Number Indonesia). Deterministik dari id produk; jika bentrok dengan
     * barcode manual produk lain, jatuh ke angka acak unik.
     */
    public function generateBarcode(Product $product): JsonResponse
    {
        $barcode = null;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $body = $attempt === 0
                ? '8999'.str_pad((string) $product->id, 8, '0', STR_PAD_LEFT)
                : '8999'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);

            if (strlen($body) !== 12) {
                continue;
            }

            $candidate = $body.(string) $this->ean13CheckDigit($body);

            if (! Product::query()->where('barcode', $candidate)->whereKeyNot($product->id)->exists()) {
                $barcode = $candidate;
                break;
            }
        }

        if ($barcode === null) {
            return response()->json([
                'message' => 'Gagal membuat barcode unik — coba lagi.',
            ], 422);
        }

        $product->update(['barcode' => $barcode]);

        AuditLogger::log('product.barcode_generated', 'Barcode dibuat untuk produk: '.$product->name.' ('.$barcode.')', $product, [
            'barcode' => $barcode,
        ], request(), null, $product->name);

        return response()->json([
            'message' => 'Barcode dibuat: '.$barcode,
            'barcode' => $barcode,
        ]);
    }

    /**
     * Digit check EAN-13 dari 12 digit pertama (posisi ganjil ×1, genap ×3).
     */
    private function ean13CheckDigit(string $twelveDigits): int
    {
        $sum = 0;

        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $twelveDigits[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    public function exportCsv()
    {
        $products = Product::query()->orderBy('name')->get(['name', 'category', 'price', 'type', 'stock']);
        $rows = [];

        foreach ($products as $product) {
            $rows[] = [
                $this->sanitizeCsvCell((string) $product->name),
                $this->sanitizeCsvCell((string) $product->category),
                $product->price,
                $this->sanitizeCsvCell((string) ($product->type ?? 'pos')),
                $product->stock ?? 0,
            ];
        }

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            fputcsv($file, ['Nama', 'Kategori', 'Harga', 'Tipe', 'Stok']);
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        $filename = 'products-'.now('Asia/Jakarta')->format('Ymd').'.csv';

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
