<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Artikel CMS — konten editorial (cerita/tips wisata). Body teks polos
 * (paragraf dipisah baris ganda) dirender aman (escape) tanpa HTML mentah.
 * Terbit hanya bila is_published + published_at terisi.
 */
class Article extends Model
{
    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'cover_image',
        'is_published', 'published_at', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image !== null
            ? route('storage.fallback', ['path' => $this->cover_image], false)
            : null;
    }

    /**
     * Paragraf untuk render publik (escape di view, bukan di sini).
     *
     * @return list<string>
     */
    public function paragraphs(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R{2,}/', $this->body)),
            fn (string $p): bool => $p !== ''
        ));
    }

    /**
     * Slug unik dari judul — sufiks -2, -3, … bila sudah dipakai.
     */
    public static function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'artikel';
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    public function deleteWithFile(): bool
    {
        if ($this->cover_image !== null) {
            Storage::disk('public')->delete($this->cover_image);
        }

        return (bool) $this->delete();
    }
}
