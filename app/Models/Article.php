<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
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
        'title', 'slug', 'excerpt', 'body', 'cover_image', 'category',
        'is_published', 'is_pinned', 'reads_count', 'published_at', 'published_notified_at', 'user_id',
    ];

    /**
     * Kategori artikel CMS (key → label UI & filter publik).
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'tips' => 'Tips',
        'berita' => 'Berita',
        'destinasi' => 'Destinasi',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_pinned' => 'boolean',
            'reads_count' => 'integer',
            'published_at' => 'date',
            'published_notified_at' => 'datetime',
        ];
    }

    /**
     * Foto tambahan dalam artikel (strip di halaman baca) — pakai tabel
     * images polymorphic yang sudah ada (pola gambar produk/unit).
     */
    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->orderBy('order')->orderBy('id');
    }

    /**
     * Tayang publik: disetujui terbit DAN jadwalnya sudah tiba (published_at
     * null = langsung tayang; tanggal depan = TERJADWAL, tayang otomatis saat
     * tanggalnya tiba — perbandingan tanggal kalender, tanpa command baru).
     */
    public function isLive(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        return $this->published_at === null
            || $this->published_at->toDateString() <= now('Asia/Jakarta')->toDateString();
    }

    /**
     * Scope konten yang tayang publik (dipakai halaman publik & teaser).
     */
    public function scopeLive($query)
    {
        return $query
            ->where('is_published', true)
            ->where(function ($q): void {
                // whereDate: kolom datetime vs string tanggal aman di SQLite
                // maupun MySQL ('2026-12-09 00:00:00' <= '2026-12-09' gagal
                // sebagai perbandingan string mentah).
                $q->whereNull('published_at')
                    ->orWhereDate('published_at', '<=', now('Asia/Jakarta')->toDateString());
            });
    }

    /**
     * Waktu baca menit (kecepatan baca Indonesia ~200 kata/menit, min 1).
     */
    public function readingTimeMinutes(): int
    {
        $words = str_word_count(strip_tags($this->body));

        return max(1, (int) ceil($words / 200));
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
