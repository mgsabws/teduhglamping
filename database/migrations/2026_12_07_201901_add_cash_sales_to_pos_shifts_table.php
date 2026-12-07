<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penjualan tunai yang tercatat selama shift — disimpan saat tutup agar
     * riwayat shift tidak perlu menghitung ulang transaksi POS per baris.
     */
    public function up(): void
    {
        Schema::table('pos_shifts', function (Blueprint $table): void {
            $table->decimal('cash_sales', 14, 2)->nullable()->after('expected_cash');
        });
    }

    public function down(): void
    {
        Schema::table('pos_shifts', function (Blueprint $table): void {
            $table->dropColumn('cash_sales');
        });
    }
};