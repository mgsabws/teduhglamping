<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Item galeri CMS — foto destinasi dengan caption & urutan tampil.
 */
class GalleryItem extends Model
{
    protected $fillable = ['image', 'caption', 'sort_order', 'is_published', 'user_id'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): string
    {
        return route('storage.fallback', ['path' => $this->image], false);
    }

    public function deleteWithFile(): bool
    {
        Storage::disk('public')->delete($this->image);

        return (bool) $this->delete();
    }
}
