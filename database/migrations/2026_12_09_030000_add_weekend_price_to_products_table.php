<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Harga weekend per produk (tiket/makanan/minuman dll) — Jumat–Minggu
 * memakai harga ini bila terisi; null = harga normal selalu dipakai.
 * Diisi owner via admin Produk; POS/gate memakai harga hari itu, reservasi
 * online memakai harga tanggal check-in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('weekend_price', 12, 2)->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('weekend_price');
        });
    }
};
