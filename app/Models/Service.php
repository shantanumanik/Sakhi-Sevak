<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'discount_price',
        'duration_minutes',
        'image',
        'is_popular',
        'is_active',
        'supports_subscription',
        'subscription_frequencies',
        'weekly_discount_percentage',
        'biweekly_discount_percentage',
        'monthly_discount_percentage',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'supports_subscription' => 'boolean',
            'subscription_frequencies' => 'array',
            'weekly_discount_percentage' => 'decimal:2',
            'biweekly_discount_percentage' => 'decimal:2',
            'monthly_discount_percentage' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ServiceSubscription::class);
    }

    public function getSubscriptionDiscount(string $frequency): float
    {
        return match ($frequency) {
            'weekly' => (float) ($this->weekly_discount_percentage ?? 10.0),
            'biweekly' => (float) ($this->biweekly_discount_percentage ?? 5.0),
            'monthly' => (float) ($this->monthly_discount_percentage ?? 15.0),
            'custom' => 8.0,
            default => 0.0,
        };
    }

    public function calculateSubscriptionPrice(string $frequency, int $visits = 4): array
    {
        $base = $this->effectivePrice();
        $discountPct = $this->getSubscriptionDiscount($frequency);
        $discountPerVisit = round(($base * $discountPct) / 100, 2);
        $pricePerVisit = round($base - $discountPerVisit, 2);
        $totalAmount = round($pricePerVisit * $visits, 2);

        return [
            'base_price_per_visit' => $base,
            'discount_percentage' => $discountPct,
            'price_per_visit' => $pricePerVisit,
            'visits_count' => $visits,
            'total_amount' => $totalAmount,
            'total_savings' => round($discountPerVisit * $visits, 2),
        ];
    }

    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'provider_services', 'service_id', 'provider_id')
            ->withPivot(['id', 'custom_price', 'is_active', 'experience_years', 'notes'])
            ->withTimestamps();
    }

    public function providerServices(): HasMany
    {
        return $this->hasMany(ProviderService::class, 'service_id');
    }

    public function effectivePrice(): float
    {
        return (float) ($this->discount_price && $this->discount_price > 0 ? $this->discount_price : $this->price);
    }
}
