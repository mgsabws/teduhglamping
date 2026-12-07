<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Jam operasional venue (hari kerja & akhir pekan) — ditampilkan di footer
 * publik & kartu jam beranda via Setting::openingHours().
 */
class OpeningHoursController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'opening_hours' => Setting::openingHours(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'weekday' => ['required', 'string', 'max:30'],
            'weekend' => ['required', 'string', 'max:30'],
        ], [
            'weekday.required' => 'Jam hari kerja wajib diisi (contoh: 08.00 - 22.00).',
            'weekend.required' => 'Jam akhir pekan wajib diisi (contoh: 07.00 - 23.00).',
        ]);

        Setting::set('opening_hours_weekday', $validated['weekday']);
        Setting::set('opening_hours_weekend', $validated['weekend']);

        AuditLogger::log(
            'settings.opening_hours_updated',
            'Jam operasional diperbarui: '.$validated['weekday'].' (hari kerja), '.$validated['weekend'].' (akhir pekan).',
            null,
            $validated,
            $request,
        );

        return response()->json([
            'success' => true,
            'message' => 'Jam operasional tersimpan — footer & beranda langsung memakai nilai baru.',
            'opening_hours' => Setting::openingHours(),
        ]);
    }
}
