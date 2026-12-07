<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal kedaluwarsa produk (makanan/minuman UMKM) — null = tidak kedaluwarsa.
     * Dipakai command products:alert-expiring (Telegram admin).
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->date('expired_date')->nullable()->after('stock');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('expired_date');
        });
    }
};