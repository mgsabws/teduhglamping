<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Artikel unggulan (pin ke atas /artikel) + penghitung reads (editor tahu
 * cerita mana yang dibaca) — Paket B rekomendasi CMS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->boolean('is_pinned')->default(false)->after('is_published');
            $table->unsignedInteger('reads_count')->default(0)->after('is_pinned');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn(['is_pinned', 'reads_count']);
        });
    }
};
