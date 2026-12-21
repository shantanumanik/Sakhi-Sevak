<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'partner_subscription_plan_id',
        'subscription_number',
        'price_paid',
        'commission_percentage',
        'priority_multiplier',
        'starts_at',
        'expires_at',
        'status',
        'payment_method',
        'payment_id',
        'auto_renew',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'price_paid' => 'decimal:2',
            'commission_percentage' => 'decimal:2',
            'priority_multiplier' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'auto_renew' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public static function generateSubscriptionNumber(): string
    {
        return 'SUB-'.date('Ym').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PartnerSubscriptionPlan::class, 'partner_subscription_plan_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_at && $this->expires_at->isFuture();
    }

    public function daysRemaining(): int
    {
        if (! $this->expires_at || $this->expires_at->isPast()) {
            return 0;
        }

        return (int) now()->diffInDays($this->expires_at, false);
    }
}
