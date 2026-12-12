<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Image;
use App\Models\Product;
use App\Models\Unit;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImageController extends Controller
{
    /**
     * Upload satu/lebih gambar untuk unit sewa.
     */
    public function storeUnit(Request $request, Unit $unit): JsonResponse
    {
        return $this->storeMany($request, $unit, 'units');
    }

    /**
     * Upload satu/lebih gambar untuk produk (UMKM/F&B/Tiket dll).
     */
    public function storeProduct(Request $request, Product $product): JsonResponse
    {
        return $this->storeMany($request, $product, 'products');
    }

    /**
     * Hapus satu gambar milik unit.
     */
    public function destroyUnitImage(Unit $unit, Image $image): JsonResponse
    {
        return $this->destroyOne($image, $unit);
    }

    /**
     * Hapus satu gambar milik produk.
     */
    public function destroyProductImage(Product $product, Image $image): JsonResponse
    {
        return $this->destroyOne($image, $product);
    }

    /**
     * Replace a single image owned by a unit.
     */
    public function replaceUnitImage(Request $request, Unit $unit, Image $image): JsonResponse
    {
        return $this->replaceOne($request, $image, $unit, 'units');
    }

    /**
     * Replace a single image owned by a product.
     */
    public function replaceProductImage(Request $request, Product $product, Image $image): JsonResponse
    {
        return $this->replaceOne($request, $image, $product, 'products');
    }

    /**
     * @return array<int, array{id:int, url:string, alt:string|null, order:int}>
     */
    protected function presentImages($model): array
    {
        return $model->images()
            ->get()
            ->map(fn (Image $image): array => [
                'id' => $image->id,
                'url' => $image->url(),
                'alt' => $image->alt,
                'order' => $image->order,
            ])
            ->values()
            ->all();
    }

    protected function storeMany(Request $request, Unit|Product $model, string $folder): JsonResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $created = [];
        $storedPaths = [];
        $removePlaceholder = false;

        try {
            DB::transaction(function () use ($request, $model, $folder, &$created, &$storedPaths, &$removePlaceholder): void {
                // Placeholder SVG buatan products:ensure-images (order 0)
                // digantikan foto asli pertama — jika tidak dihapus, sort
                // (order, id) di homepage/POS selalu memilih placeholder.
                if ($model instanceof Product) {
                    $placeholderPath = 'products/product-'.$model->id.'.svg';
                    $placeholder = $model->images()->where('path', $placeholderPath)->first();
                    if ($placeholder !== null) {
                        $placeholder->delete();
                        $removePlaceholder = true;
                    }
                }

                foreach ($request->file('images') as $file) {
                    $path = $file->store('uploads/images/'.$folder.'/'.$model->id, 'public');

                    if ($path === false) {
                        throw new \RuntimeException('Penyimpanan gambar gagal.');
                    }

                    $storedPaths[] = $path;
                    $image = $model->images()->create([
                        'path' => $path,
                        'alt' => $file->getClientOriginalName(),
                        'order' => ((int) $model->images()->max('order')) + 1,
                    ]);

                    AuditLogger::log(
                        'image.uploaded',
                        'Foto diunggah untuk '.class_basename($model).' #'.$model->id,
                        $model,
                        [
                            'image_id' => $image->id,
                            'owner_type' => $model::class,
                            'owner_id' => $model->id,
                            'alt' => $image->alt,
                        ],
                        $request,
                        array_merge(AuditLogger::fileMeta($file), ['file_path' => $path]),
                        AuditLogger::subjectLabel($model)
                    );

                    $created[] = [
                        'id' => $image->id,
                        'url' => $image->url(),
                        'alt' => $image->alt,
                        'order' => $image->order,
                    ];
                }
            });

            if ($model instanceof Product && $removePlaceholder) {
                $placeholderPath = 'products/product-'.$model->id.'.svg';
                $absolutePlaceholderPath = storage_path('app/public/'.$placeholderPath);

                if (is_file($absolutePlaceholderPath)) {
                    @unlink($absolutePlaceholderPath);
                }
            }
        } catch (Throwable $e) {
            Storage::disk('public')->delete($storedPaths);
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengunggah gambar. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => count($created).' gambar berhasil diunggah.',
            'data' => $this->presentImages($model),
        ], 201);
    }

    protected function destroyOne(Image $image, Unit|Product $owner): JsonResponse
    {
        // Pastikan gambar benar-benar milik resource yang diakses (anti-IDOR).
        if ($image->imageable_type !== $owner::class || (int) $image->imageable_id !== (int) $owner->id) {
            return response()->json([
                'success' => false,
                'message' => 'Gambar tidak ditemukan pada resource ini.',
            ], 404);
        }

        $meta = [
            'image_id' => $image->id,
            'owner_type' => $owner::class,
            'owner_id' => $owner->id,
            'alt' => $image->alt,
        ];
        $file = [
            'file_name' => basename($image->path),
            'file_path' => $image->path,
        ];

        Storage::disk('public')->delete($image->path);
        $image->delete();

        AuditLogger::log(
            'image.deleted',
            'Foto dihapus dari '.class_basename($owner).' #'.$owner->id,
            $owner,
            $meta,
            request(),
            $file,
            AuditLogger::subjectLabel($owner)
        );

        return response()->json([
            'success' => true,
            'message' => 'Gambar dihapus.',
            'data' => $this->presentImages($owner),
        ]);
    }

    protected function replaceOne(Request $request, Image $image, Unit|Product $owner, string $folder): JsonResponse
    {
        if ($image->imageable_type !== $owner::class || (int) $image->imageable_id !== (int) $owner->id) {
            return response()->json([
                'success' => false,
                'message' => 'Gambar tidak ditemukan pada resource ini.',
            ], 404);
        }

        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $oldPath = $image->path;
        $newPath = $validated['image']->store('uploads/images/'.$folder.'/'.$owner->id, 'public');

        if ($newPath === false) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan gambar pengganti.',
            ], 500);
        }

        try {
            DB::transaction(function () use ($image, $validated, $newPath): void {
                $image->update([
                    'path' => $newPath,
                    'alt' => $validated['image']->getClientOriginalName(),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPath);
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui gambar. Silakan coba lagi.',
            ], 500);
        }

        Storage::disk('public')->delete($oldPath);

        AuditLogger::log(
            'image.replaced',
            'Foto diganti pada '.class_basename($owner).' #'.$owner->id,
            $owner,
            ['image_id' => $image->id, 'owner_type' => $owner::class, 'owner_id' => $owner->id, 'alt' => $image->alt],
            $request,
            array_merge(AuditLogger::fileMeta($validated['image']), ['file_path' => $newPath, 'previous_file_path' => $oldPath]),
            AuditLogger::subjectLabel($owner)
        );

        return response()->json([
            'success' => true,
            'message' => 'Gambar berhasil diganti.',
            'data' => $this->presentImages($owner),
        ]);
    }
}
