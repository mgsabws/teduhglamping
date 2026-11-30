<?php

namespace Database\Seeders;

use App\Models\Image;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageSeeder extends Seeder
{
    public function run(): void
    {
        $attach = [
            'Tenda Premium Glamping' => ['seed/images/glamping-1.svg', 'seed/images/glamping-2.svg', 'seed/images/glamping-3.svg'],
            'Aula Bugar Baca' => ['seed/images/aula-1.svg', 'seed/images/aula-2.svg'],
            'Set Alat Pendakian' => ['seed/images/alat-1.svg', 'seed/images/alat-2.svg', 'seed/images/alat-3.svg'],
            'Paket Kopi Jitu' => ['seed/images/kopi-ijen-1.svg', 'seed/images/kopi-ijen-2.svg'],
            'Americano' => ['seed/images/kopi-ijen-1.svg'],
            'Nasi Goreng' => ['seed/images/kacang-1.svg'],
            'Teh (Hangat / Es)' => ['seed/images/teh-1.svg'],
        ];

        foreach ($attach as $name => $files) {
            $model = Unit::query()->where('name', $name)->first()
                ?? Product::query()->where('name', $name)->first();

            if ($model === null) {
                Log::warning('ImageSeeder: nama tidak ditemukan', ['name' => $name]);

                continue;
            }

            foreach ($files as $i => $path) {
                $disk = Storage::disk('public');

                if (! $disk->exists($path)) {
                    $sourcePath = database_path('seeders/images/'.basename($path));
                    $contents = is_file($sourcePath) ? file_get_contents($sourcePath) : false;

                    if ($contents === false || ! $disk->put($path, $contents)) {
                        Log::warning('ImageSeeder: file gambar tidak dapat disiapkan', [
                            'name' => $name,
                            'path' => $path,
                        ]);

                        continue;
                    }
                }

                Image::updateOrCreate(
                    [
                        'imageable_type' => $model::class,
                        'imageable_id' => $model->id,
                        'path' => $path,
                    ],
                    [
                        'order' => $i + 1,
                        'alt' => $name,
                    ],
                );
            }
        }
    }
}
