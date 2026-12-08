<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class UnitBlock extends Model
{
    protected $fillable = ['unit_id', 'date', 'date_to', 'reason', 'user_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'date_to' => 'date',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Malam terakhir yang terblokir (date_to null = satu tanggal saja).
     */
    public function lastNight(): Carbon
    {
        return $this->date_to ?? $this->date;
    }
}
