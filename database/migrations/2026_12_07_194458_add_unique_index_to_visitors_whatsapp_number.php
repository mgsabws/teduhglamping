<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unique index visitors.whatsapp_number — pengaman terakhir dedupe tamu.
     *
     * Semua jalur pembuatan visitor sudah reuse baris berdasarkan nomor
     * ternormalisasi (checkout & chatbot, dikunci lockForUpdate); index ini
     * menjamin invariant di level database. Baris bernilai NULL (walk-in POS)
     * tidak terpengaruh — UNIQUE mengizinkan banyak NULL.
     *
     * Sebelum index dipasang, duplikat (jika ada dari data lama) digabung:
     * reservasi dialihkan ke visitor tertua per nomor, duplikat dihapus.
     */
    public function up(): void
    {
        DB::table('visitors')
            ->whereNotNull('whatsapp_number')
            ->select('whatsapp_number')
            ->groupBy('whatsapp_number')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('whatsapp_number')
            ->each(function (string $number): void {
                $ids = DB::table('visitors')->where('whatsapp_number', $number)->orderBy('id')->pluck('id');
                $keeper = $ids->shift();

                DB::table('reservations')->whereIn('visitor_id', $ids)->update(['visitor_id' => $keeper]);
                DB::table('visitors')->whereIn('id', $ids)->delete();
            });

        Schema::table('visitors', function (Blueprint $table): void {
            if (Schema::hasIndex('visitors', 'visitors_whatsapp_number_index')) {
                $table->dropIndex('visitors_whatsapp_number_index');
            }

            $table->unique('whatsapp_number');
        });
    }

    public function down(): void
    {
        Schema::table('visitors', function (Blueprint $table): void {
            $table->dropUnique(['whatsapp_number']);
            $table->index('whatsapp_number');
        });
    }
};
