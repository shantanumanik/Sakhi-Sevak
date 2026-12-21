<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'booking_id',
        'payout_number',
        'payout_method',
        'gross_amount',
        'platform_fee',
        'tds_amount',
        'net_amount',
        'currency',
        'upi_id',
        'bank_account',
        'gateway_payout_id',
        'status',
        'failure_reason',
        'processed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'tds_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'processed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function isProcessed(): bool
    {
        return $this->status === 'processed';
    }

    public static function generatePayoutNumber(): string
    {
        return 'POUT-'.strtoupper(substr(uniqid(), -8));
    }
}
