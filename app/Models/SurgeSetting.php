<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurgeSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_active',
        'multiplier',
        'reason',
        'surge_label',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'multiplier' => 'float',
    ];

    public static function current(): ?self
    {
        return self::where('is_active', true)->latest()->first();
    }
}
