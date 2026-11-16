<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorageFallbackController extends Controller
{
    /**
     * Fallback untuk host yang menonaktifkan symlink() (public/storage -> storage/app/public).
     * Hanya aktif jika file fisik tidak ada di public/storage (symlink/folder).
     */
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $path = str_replace(['..', '\\'], ['', '/'], $path);

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }
}
