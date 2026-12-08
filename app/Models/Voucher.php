<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Voucher promo reservasi online — owner yang membuat nilai (kode, diskon,
 * masa aktif, limit) via admin; penerapan diskon SELALU server-side saat
 * checkout (ReservationController), frontend tidak menghitung sendiri.
 */
class Voucher extends Model
{
    use HasFactory;

    public const TYPE_FLAT = 'flat';

    public const TYPE_PERCENT = 'percent';

    protected $fillable = [
        'code', 'type', 'value', 'max_discount', 'min_purchase',
        'starts_at', 'ends_at', 'usage_limit', 'is_active', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => 'string',
            'value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Aktif & masa aktif mencakup tanggal (perbandingan TANGGAL KALENDER
     * string — bebas ambigu zona waktu: cast 'date' menghasilkan Carbon UTC
     * sementara now('Asia/Jakarta') WIB, perbandingan instant bisa bergeser
     * 7 jam di batas hari).
     */
    public function isValidForDate(Carbon $date): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $day = $date->toDateString();

        return $day >= $this->starts_at->toDateString()
            && $day <= $this->ends_at->toDateString();
    }

    /**
     * Kuota masih tersedia (usage_limit null = tanpa batas).
     */
    public function hasQuota(): bool
    {
        return $this->usage_limit === null || $this->used_count < $this->usage_limit;
    }

    /**
     * Nominal diskon untuk total sebelum diskon — flat: min(value, total);
     * percent: min(total × value/100, max_discount bila ada). Tidak pernah
     * melebihi total (bayar minimal Rp 0).
     */
    public function discountFor(float $total): float
    {
        if ($this->type === self::TYPE_PERCENT) {
            $discount = $total * ((float) $this->value / 100);

            if ($this->max_discount !== null) {
                $discount = min($discount, (float) $this->max_discount);
            }

            return round(min($discount, $total), 2);
        }

        return round(min((float) $this->value, $total), 2);
    }

    /**
     * Label ringkas untuk UI/CSV: "Diskon Rp 10.000" / "Diskon 10% (maks Rp 5.000)".
     */
    public function summaryLabel(): string
    {
        if ($this->type === self::TYPE_PERCENT) {
            $percent = (float) $this->value;
            $percentLabel = $percent == floor($percent)
                ? (string) (int) $percent
                : number_format($percent, 1, ',', '');

            $label = 'Diskon '.$percentLabel.'%';

            return $this->max_discount !== null
                ? $label.' (maks Rp '.number_format((float) $this->max_discount, 0, ',', '.').')'
                : $label;
        }

        return 'Diskon Rp '.number_format((float) $this->value, 0, ',', '.');
    }
}
