<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengeluaran BUMDes (belanja bahan, operasional, maintenance, honor,
 * kegiatan, lainnya) — pasangan penerimaan Buku Kas Harian untuk arus kas
 * neto bulanan & rekap pertanggungjawaban. Dicatat admin/kasir senior.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('category', 30);
            $table->decimal('amount', 12, 2);
            $table->string('note', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('date');
            $table->index(['category', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
