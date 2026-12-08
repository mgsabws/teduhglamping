<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori artikel CMS (tips/berita/destinasi) + index kombinasi untuk
 * filter publik (is_published + category) sesuai pola db-performance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->string('category', 20)->nullable()->after('slug');
            $table->index(['is_published', 'category'], 'articles_published_category_index');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex('articles_published_category_index');
            $table->dropColumn('category');
        });
    }
};
