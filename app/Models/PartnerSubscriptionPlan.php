<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PartnerSubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'badge',
        'description',
        'price',
        'duration_days',
        'commission_percentage',
        'priority_multiplier',
        'lead_priority',
        'perks',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_days' => 'integer',
            'commission_percentage' => 'decimal:2',
            'priority_multiplier' => 'decimal:2',
            'lead_priority' => 'boolean',
            'perks' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public static function boot(): void
    {
        parent::boot();

        static::creating(function ($plan) {
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(PartnerSubscription::class);
    }

    public function activeSubscribers(): HasMany
    {
        return $this->hasMany(PartnerSubscription::class)->where('status', 'active');
    }

    public function providers(): HasMany
    {
        return $this->hasMany(User::class, 'partner_subscription_plan_id');
    }
}
