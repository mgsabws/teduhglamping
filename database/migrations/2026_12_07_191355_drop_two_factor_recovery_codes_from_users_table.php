<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode pemulihan 2FA dihapus atas permintaan owner:
     * - aktivasi 2FA kini langsung redirect ke dashboard
     * - perangkat yang sudah terverifikasi 2FA cukup diverifikasi ulang
     *   seminggu sekali (cookie trust terenkripsi 7 hari)
     * - ponsel hilang → admin lain pakai tombol "Reset 2FA" di menu Pengguna
     * (atau intervensi DB bila hanya ada satu admin).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('two_factor_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_recovery_codes')->nullable();
        });
    }
};
