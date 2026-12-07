<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // Data keluarga untuk penyewaan glamping/tenda
            $table->string('ktp_number', 20)->nullable()->after('package_duration_hours');
            $table->string('ktp_name', 255)->nullable()->after('ktp_number');
            $table->string('marriage_certificate_number', 50)->nullable()->after('ktp_name');
            $table->date('marriage_date')->nullable()->after('marriage_certificate_number');
            $table->boolean('is_family_booking')->default(false)->after('marriage_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn([
                'ktp_number',
                'ktp_name',
                'marriage_certificate_number',
                'marriage_date',
                'is_family_booking',
            ]);
        });
    }
};
