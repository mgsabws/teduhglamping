<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Expense extends Model
{
    /**
     * Kategori pengeluaran (key → label UI & CSV). String key + map PHP
     * (bukan enum) supaya menambah kategori cukup satu baris di sini —
     * tanpa migrasi ulang.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'belanja' => 'Belanja Bahan/Produk',
        'operasional' => 'Operasional',
        'maintenance' => 'Maintenance/Perbaikan',
        'honor' => 'Honor/Upah Tenaga',
        'kegiatan' => 'Kegiatan/Acara',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = ['date', 'category', 'amount', 'note', 'user_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Foto nota pembelian (opsional) — pakai tabel images polymorphic yang
     * sudah ada (pola Product/Unit), folder uploads/images/expenses/{id}.
     */
    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->orderBy('order')->orderBy('id');
    }
}
