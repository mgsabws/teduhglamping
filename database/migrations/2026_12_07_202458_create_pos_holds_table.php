<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pesanan ditahan (hold) — kasir menyimpan keranjang sementara saat
     * pelanggan lain perlu dilayani lebih dulu, lalu melanjutkan/menghapus
     * belakangan. Items = snapshot keranjang (divalidasi ulang saat
     * checkout sungguhan).
     */
    public function up(): void
    {
        Schema::create('pos_holds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('items');
            $table->string('note', 100)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_holds');
    }
};
