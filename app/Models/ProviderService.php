<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderService extends Model
{
    use HasFactory;

    protected $table = 'provider_services';

    protected $fillable = [
        'provider_id',
        'service_id',
        'custom_price',
        'is_active',
        'experience_years',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'custom_price' => 'decimal:2',
            'is_active' => 'boolean',
            'experience_years' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function effectivePrice(): float
    {
        if ($this->custom_price && $this->custom_price > 0) {
            return (float) $this->custom_price;
        }

        return (float) ($this->service?->effectivePrice() ?? 0.0);
    }
}
