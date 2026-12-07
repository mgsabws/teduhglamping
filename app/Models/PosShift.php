<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosShift extends Model
{
    protected $fillable = [
        'user_id', 'opening_cash', 'opened_at',
        'closing_cash_actual', 'expected_cash', 'cash_sales', 'qris_sales', 'transfer_sales',
        'variance', 'notes', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'decimal:2',
            'closing_cash_actual' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'cash_sales' => 'decimal:2',
            'qris_sales' => 'decimal:2',
            'transfer_sales' => 'decimal:2',
            'variance' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Shift yang masih berjalan (belum ditutup).
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }
}
