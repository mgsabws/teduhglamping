<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Diskon per transaksi POS (negosiasi/member) — nilai & alasan wajib
     * diaudit; total_amount = subtotal − discount_amount.
     */
    public function up(): void
    {
        Schema::table('pos_transactions', function (Blueprint $table): void {
            $table->decimal('discount_amount', 14, 2)->default(0)->after('total_amount');
            $table->string('discount_reason', 255)->nullable()->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('pos_transactions', function (Blueprint $table): void {
            $table->dropColumn(['discount_amount', 'discount_reason']);
        });
    }
};
