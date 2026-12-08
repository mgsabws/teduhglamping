<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blokir tanggal per unit sewa (glamping/aula/alat wisata) — acara desa,
 * maintenance, libur pribadi owner. Unit terblokir TIDAK bisa dipesan baru
 * pada malam-malam blokir (kalender publik & checkout), tetapi check-in
 * reservasi yang sudah ada tetap berlaku (blokir tidak memutus reservasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->date('date_to')->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['unit_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_blocks');
    }
};
