<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voucher promo reservasi online — kode diskon yang dibuat owner via admin
 * (flat Rp / persen %, masa aktif, minimum transaksi, limit pemakaian).
 * Diterapkan server-side saat checkout (total dihitung ulang, bukan dari
 * frontend); reservasi menyimpan voucher_id + discount_amount sebagai jejak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('type', 10)->default('flat'); // flat | percent
            $table->decimal('value', 12, 2); // nominal Rp (flat) atau persen (percent)
            $table->decimal('max_discount', 12, 2)->nullable(); // cap diskon percent
            $table->decimal('min_purchase', 12, 2)->nullable(); // minimum total sebelum diskon
            $table->date('starts_at');
            $table->date('ends_at');
            $table->unsignedInteger('usage_limit')->nullable(); // null = tanpa batas
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreignId('voucher_id')->nullable()->after('total_price')->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0)->after('voucher_id');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn('discount_amount');
        });

        Schema::dropIfExists('vouchers');
    }
};
