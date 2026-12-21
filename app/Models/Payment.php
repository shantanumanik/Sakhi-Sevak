<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'user_id',
        'booking_id',
        'membership_plan_id',
        'type', // booking_payment, membership_purchase, wallet_topup, refund, provider_payout
        'method', // cash, wallet, razorpay
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_signature',
        'amount',
        'fee',
        'tax',
        'net_amount',
        'status', // pending, successful, failed, refunded
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'tax' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class);
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'successful';
    }
}
