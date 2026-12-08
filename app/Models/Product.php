<?php

namespace App\Models;

use App\Services\ChatbotService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        // Data produk berubah (termasuk harga) → konteks harga chatbot harus segar
        static::saved(fn () => Cache::forget(ChatbotService::CONTEXT_CACHE_KEY));
        static::deleted(fn () => Cache::forget(ChatbotService::CONTEXT_CACHE_KEY));
    }

    protected $fillable = [
        'name', 'barcode', 'category', 'price', 'weekend_price', 'type', 'stock', 'for_kasir_makanan', 'expired_date',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'weekend_price' => 'decimal:2',
            'stock' => 'integer',
            'for_kasir_makanan' => 'boolean',
            'type' => 'string',
            'category' => 'string',
            'expired_date' => 'date',
            'is_low_stock' => 'boolean',
        ];
    }

    /**
     * Hari weekend = Jumat–Minggu (weekend_price dipakai bila terisi).
     */
    public function isWeekendDay(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY, Carbon::SUNDAY], true);
    }

    /**
     * Harga efektif untuk tanggal tertentu: weekend_price bila hari
     * Jumat–Minggu DAN terisi; selain itu harga normal. Sumber tunggal
     * harga POS/gate/reservasi — frontend tidak boleh menghitung sendiri.
     */
    public function priceForDate(Carbon $date): float
    {
        if ($this->weekend_price !== null && $this->isWeekendDay($date)) {
            return (float) $this->weekend_price;
        }

        return (float) $this->price;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= 5;
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ReservationAddon::class);
    }

    public function posDetails(): HasMany
    {
        return $this->hasMany(PosTransactionDetail::class);
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->orderBy('order')->orderBy('id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('created_at');
    }
}
