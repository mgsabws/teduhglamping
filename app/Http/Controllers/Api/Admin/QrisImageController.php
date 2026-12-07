<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Gambar QRIS statis kasir — diunggah sekali oleh admin, ditampilkan di
 * layar checkout POS saat metode QRIS dipilih (pelanggan scan dari layar).
 */
class QrisImageController extends Controller
{
    private const SETTING_KEY = 'qris_image_path';

    public function show(): JsonResponse
    {
        $path = Setting::get(self::SETTING_KEY);

        return response()->json([
            'path' => $path,
            'url' => $path !== null ? Storage::disk('public')->url($path) : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'qris' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'qris.required' => 'Pilih file gambar QRIS dulu.',
            'qris.image' => 'File harus gambar (jpg/png/webp).',
            'qris.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        // Ganti gambar lama: hapus file sebelumnya agar disk tidak menumpuk.
        $oldPath = Setting::get(self::SETTING_KEY);
        if ($oldPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        $path = $request->file('qris')->store('uploads/qris', 'public');

        if ($path === false) {
            throw new RuntimeException('Penyimpanan gambar gagal.');
        }

        Setting::set(self::SETTING_KEY, $path);

        AuditLogger::log('settings.qris_updated', 'Gambar QRIS kasir diunggah/diganti.', null, [
            'path' => $path,
        ], $request);

        return response()->json([
            'message' => 'QRIS kasir tersimpan — otomatis tampil di layar checkout saat metode QRIS dipilih.',
            'url' => Storage::disk('public')->url($path),
        ]);
    }

    public function destroy(): JsonResponse
    {
        $path = Setting::get(self::SETTING_KEY);

        if ($path === null) {
            return response()->json(['message' => 'Belum ada gambar QRIS yang diunggah.'], 404);
        }

        Storage::disk('public')->delete($path);
        Setting::set(self::SETTING_KEY, null);

        AuditLogger::log('settings.qris_removed', 'Gambar QRIS kasir dihapus.', null, [
            'path' => $path,
        ], request());

        return response()->json(['message' => 'Gambar QRIS dihapus.']);
    }
}
