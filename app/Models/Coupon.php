<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'title',
        'description',
        'discount_type', // fixed, percentage
        'discount_value',
        'min_order_value',
        'max_discount',
        'usage_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_order_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Determine if coupon is valid for a given order amount.
     */
    public function isValidFor(float $subtotal, ?string &$reason = null): bool
    {
        if (! $this->is_active) {
            $reason = 'This coupon is no longer active.';

            return false;
        }

        if ($this->starts_at && now()->lt($this->starts_at)) {
            $reason = 'This coupon is not valid yet.';

            return false;
        }

        if ($this->expires_at && now()->gt($this->expires_at)) {
            $reason = 'This coupon has expired.';

            return false;
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            $reason = 'This coupon usage limit has been reached.';

            return false;
        }

        if ($subtotal < (float) $this->min_order_value) {
            $reason = 'Minimum order value of ₹'.number_format((float) $this->min_order_value, 2).' required.';

            return false;
        }

        return true;
    }

    /**
     * Calculate discount amount against order subtotal.
     */
    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === 'percentage') {
            $discount = ($subtotal * (float) $this->discount_value) / 100.0;
            if ($this->max_discount !== null && $this->max_discount > 0) {
                $discount = min($discount, (float) $this->max_discount);
            }

            return round($discount, 2);
        }

        // Fixed discount
        return round(min($subtotal, (float) $this->discount_value), 2);
    }

    public function incrementUsage(): void
    {
        $this->increment('used_count');
    }
}
