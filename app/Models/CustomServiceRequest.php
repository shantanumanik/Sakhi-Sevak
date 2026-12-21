<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomServiceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'category_id',
        'service_name',
        'description',
        'suggested_price',
        'duration_minutes',
        'status',
        'admin_notes',
        'approved_service_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'suggested_price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approvedService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'approved_service_id');
    }
}
