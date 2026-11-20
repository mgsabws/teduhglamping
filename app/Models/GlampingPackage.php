<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GlampingPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'duration_hours',
        'price',
        'includes',
        'facilities',
        'requirements',
        'notes',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'price' => 'decimal:2',
            'includes' => 'array',
            'facilities' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
