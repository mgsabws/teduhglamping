<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom datetime turunan check_in_at / check_out_at (wall-clock Jakarta)
     * + index — menggantikan deteksi overlap STR_TO_DATE per-row dengan range
     * scan ter-index pada query ketersediaan (AvailabilityService).
     *
     * Sumber kebenaran tetap kolom date+time; model Reservation men-sinkronkan
     * kedua kolom ini pada setiap save (lihat Reservation::booted).
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->datetime('check_in_at')->nullable()->after('check_out_time');
            $table->datetime('check_out_at')->nullable()->after('check_in_at');
        });

        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement("UPDATE reservations SET
                check_in_at = datetime(date(check_in_date) || ' ' || COALESCE(time(check_in_time), '00:00:00')),
                check_out_at = datetime(date(check_out_date) || ' ' || COALESCE(time(check_out_time), '23:59:59'))
                WHERE check_in_date IS NOT NULL");
        } else {
            DB::statement("UPDATE reservations SET
                check_in_at = STR_TO_DATE(CONCAT(DATE(check_in_date), ' ', COALESCE(check_in_time, '00:00:00')), '%Y-%m-%d %H:%i:%s'),
                check_out_at = STR_TO_DATE(CONCAT(DATE(check_out_date), ' ', COALESCE(check_out_time, '23:59:59')), '%Y-%m-%d %H:%i:%s')
                WHERE check_in_date IS NOT NULL");
        }

        Schema::table('reservations', function (Blueprint $table): void {
            $table->index('check_in_at');
            $table->index('check_out_at');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex(['check_in_at']);
            $table->dropIndex(['check_out_at']);
            $table->dropColumn(['check_in_at', 'check_out_at']);
        });
    }
};
