<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rincian penjualan per metode saat shift ditutup (cash sudah ada di
     * cash_sales) — riwayat shift & audit tutup kas lebih lengkap.
     */
    public function up(): void
    {
        Schema::table('pos_shifts', function (Blueprint $table): void {
            $table->decimal('qris_sales', 14, 2)->nullable()->after('cash_sales');
            $table->decimal('transfer_sales', 14, 2)->nullable()->after('qris_sales');
        });
    }

    public function down(): void
    {
        Schema::table('pos_shifts', function (Blueprint $table): void {
            $table->dropColumn(['qris_sales', 'transfer_sales']);
        });
    }
};
