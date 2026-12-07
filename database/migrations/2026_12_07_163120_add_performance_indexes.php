<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index untuk pola query nyata aplikasi:
     * - payments(provider, provider_order_id): lookup webhook Midtrans di setiap
     *   notifikasi (where provider + provider_order_id).
     * - pos_transactions(user_id, created_at): riwayat kasir (equality user +
     *   rentang tanggal + urut terbaru). Composite ini melayani query berbeda
     *   dari index FK user_id yang sudah ada (hindari filesort).
     * - visitors.whatsapp_number: cek anti-duplikat pesanan saat reservasi dibuat.
     *   Bukan unique: data lama bisa berisi duplikat (normalisasi 08↔62 baru
     *   ditambah belakangan); unique perlu dedupe data dulu (staged change).
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['provider', 'provider_order_id']);
        });

        Schema::table('pos_transactions', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('visitors', function (Blueprint $table): void {
            $table->index('whatsapp_number');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['provider', 'provider_order_id']);
        });

        Schema::table('pos_transactions', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('visitors', function (Blueprint $table): void {
            $table->dropIndex(['whatsapp_number']);
        });
    }
};
