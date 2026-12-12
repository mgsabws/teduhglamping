<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use HasFactory;

    /**
     * Status reservasi yang dianggap lunas (pembayaran selesai).
     * Dipakai bersama oleh laporan, notifikasi kasir, e-ticket, void, dan
     * tampilan status tamu — satu sumber kebenaran agar tidak ada file yang
     * melenceng daftarnya.
     */
    public const PAID_STATUSES = ['paid', 'confirmed'];

    /** @var list<string> */
    public const REVENUE_STATUSES = ['paid', 'confirmed', 'checked_in', 'checked_out'];

    public const ORDER_CODE_PREFIX_ONLINE = 'SIRES-';

    public const ORDER_CODE_PREFIX_POS = 'POS-';

    /**
     * Generate order code unik ({PREFIX} + 8 karakter acak) dengan cek duplikat.
     */
    public static function generateUniqueOrderCode(string $prefix): string
    {
        do {
            $orderCode = $prefix.Str::upper(Str::random(8));
        } while (self::query()->where('order_code', $orderCode)->exists());

        return $orderCode;
    }

    protected $fillable = [
        'order_code', 'visitor_id', 'pos_transaction_id', 'unit_id', 'package_id', 'package_name', 'package_duration_hours',
        'check_in_date', 'check_in_time', 'check_out_date', 'check_out_time',
        'total_price', 'voucher_id', 'discount_amount', 'status', 'pos_prepared_at', 'pos_taken_at', 'reminder_sent_at',
        // Data keluarga untuk penyewaan glamping/tenda
        'ktp_number', 'ktp_name', 'marriage_certificate_number', 'marriage_date', 'is_family_booking',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'package_duration_hours' => 'integer',
            'total_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'status' => 'string',
            'reminder_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // check_in_at / check_out_at (kolom turunan ber-index untuk query
        // ketersediaan) selalu disinkronkan dari kolom date+time saat save —
        // satu chokepoint, tidak mungkin drift dari sumber kebenarannya.
        static::saving(function (Reservation $reservation): void {
            $reservation->check_in_at = $reservation->checkInAt();
            $reservation->check_out_at = $reservation->checkOutAt();
        });
    }

    public function checkInAt(): ?Carbon
    {
        if (! $this->check_in_date) {
            return null;
        }

        return Carbon::parse($this->check_in_date->format('Y-m-d').' '.($this->check_in_time ?? '00:00:00'));
    }

    public function checkOutAt(): ?Carbon
    {
        if (! $this->check_out_date) {
            return null;
        }

        return Carbon::parse($this->check_out_date->format('Y-m-d').' '.($this->check_out_time ?? '23:59:59'));
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function posTransaction(): BelongsTo
    {
        return $this->belongsTo(PosTransaction::class)->withTrashed();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ReservationAddon::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Pastikan reservasi memiliki e-ticket QR (SHA-256) untuk discanner check-in.
     */
    public function ensureTicket(): Ticket
    {
        /** @var Ticket $ticket */
        $ticket = $this->ticket()->firstOrCreate([], [
            'unique_hash_sha256' => hash('sha256', $this->order_code.'|'.Str::uuid()),
            'is_used' => false,
        ]);

        return $ticket;
    }
}
