<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AulaPackage;
use App\Models\GlampingPackage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manajemen paket glamping & aula untuk owner — harga/durasi paket diubah
 * lewat UI tanpa deploy. Form submit ke route API admin yang sudah ada
 * (middleware auth+web → sesi admin jalan; validasi & audit di sana).
 */
class PackageController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type') === 'aula' ? 'aula' : 'glamping';

        $editing = null;
        if ($request->filled('edit')) {
            $editing = $type === 'aula'
                ? AulaPackage::query()->find($request->integer('edit'))
                : GlampingPackage::query()->find($request->integer('edit'));
        }

        return view('admin.packages.index', [
            'type' => $type,
            'glamping' => GlampingPackage::query()->orderBy('sort_order')->orderBy('id')->get(),
            'aula' => AulaPackage::query()->orderBy('sort_order')->orderBy('id')->get(),
            'editing' => $editing,
        ]);
    }
}
