<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 2FA TOTP (RFC 6238) untuk login:
     * - two_factor_secret: rahasia base32, dienkripsi di level atribut (cast encrypted)
     * - two_factor_confirmed_at: kode pertama berhasil diverifikasi saat setup
     * - two_factor_recovery_codes: array hash (bcrypt) kode cadangan sekali pakai,
     *   juga dienkripsi — mencegah lockout saat ponsel hilang.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['two_factor_secret', 'two_factor_confirmed_at', 'two_factor_recovery_codes']);
        });
    }
};
