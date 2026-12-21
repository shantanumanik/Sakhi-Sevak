<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingTelematicsBreadcrumb extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'provider_id',
        'latitude',
        'longitude',
        'speed',
        'heading',
        'distance_from_prev_km',
        'cumulative_distance_km',
        'recorded_at',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'speed' => 'decimal:2',
        'heading' => 'decimal:2',
        'distance_from_prev_km' => 'decimal:3',
        'cumulative_distance_km' => 'decimal:2',
        'recorded_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }
}
