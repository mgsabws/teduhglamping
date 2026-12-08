<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ENUM status reservasi tidak memuat 'checked_out' (ditulis oleh
 * reservations:auto-checkout) — MySQL menolak dengan 1265 "Data truncated"
 * sehingga command gagal tiap jam di produksi (sqlite test tidak mengonstrain
 * enum → tak tertangkap test). Tambah 'checked_out' + 'checked_in' (dibaca VISITING /
 * SPEND statuses) agar skema cocok dengan kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return; // sqlite (test): enum = varchar tanpa constraint — no-op.
        }

        DB::statement(
            "ALTER TABLE reservations MODIFY status ENUM('pending','waiting_verification','paid','confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'pending'"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Peringatan: baris berstatus checked_in/checked_out akan ter-truncate
        // jika down dijalankan saat ada baris dengan status tersebut.
        DB::statement(
            "ALTER TABLE reservations MODIFY status ENUM('pending','waiting_verification','paid','confirmed','cancelled') NOT NULL DEFAULT 'pending'"
        );
    }
};
