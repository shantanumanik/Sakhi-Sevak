<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_number',
        'customer_id',
        'provider_id',
        'service_id',
        'service_subscription_id',
        'visit_sequence',
        'status', // pending, offer_sent, accepted, on_the_way, in_progress, completed, cancelled, refunded
        'scheduled_at',
        'time_slot',
        'address',
        'house_flat_no',
        'landmark',
        'address_label',
        'city',
        'state',
        'pincode',
        'latitude',
        'longitude',
        'technician_lat',
        'technician_lng',
        'eta_minutes',
        'distance_km',
        'distance_travelled_km',
        'notes',
        'before_photos',
        'after_photos',
        'service_amount',
        'discount_amount',
        'surge_amount',
        'surge_multiplier',
        'tax_amount',
        'total_amount',
        'tip_amount',
        'tip_payment_status',
        'payment_mode', // cash, wallet, online
        'payment_status', // pending, paid, refunded, failed
        'start_otp',
        'otp_verified_at',
        'started_at',
        'completed_at',
        'warranty_expires_at',
        'warranty_status',
        'parent_booking_id',
        'is_revisit',
        'revisit_reason',
        'coupon_id',
        'coupon_code',
        'invoice_number',
        'invoice_date',
        'tax_rate',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'sac_code',
        'tds_rate',
        'tds_amount',
        'cancelled_at',
        'cancellation_reason',
        'rescheduled_at',
        'reschedule_count',
        'reschedule_reason',
        'offer_sent_at',
        'offer_expires_at',
        'reminder_24h_sent',
        'reminder_1h_sent',
    ];

    protected $hidden = [
        'start_otp',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'reschedule_count' => 'integer',
            'otp_verified_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'warranty_expires_at' => 'datetime',
            'invoice_date' => 'datetime',
            'is_revisit' => 'boolean',
            'cancelled_at' => 'datetime',
            'offer_sent_at' => 'datetime',
            'offer_expires_at' => 'datetime',
            'service_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'surge_amount' => 'decimal:2',
            'surge_multiplier' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tds_rate' => 'decimal:2',
            'tds_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'tip_amount' => 'decimal:2',
            'technician_lat' => 'decimal:7',
            'technician_lng' => 'decimal:7',
            'eta_minutes' => 'integer',
            'distance_km' => 'decimal:2',
            'distance_travelled_km' => 'decimal:2',
            'visit_sequence' => 'integer',
            'before_photos' => 'array',
            'after_photos' => 'array',
            'reminder_24h_sent' => 'boolean',
            'reminder_1h_sent' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceSubscription(): BelongsTo
    {
        return $this->belongsTo(ServiceSubscription::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(BookingOffer::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(BookingStatusLog::class)->orderBy('created_at', 'desc');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BookingMessage::class);
    }

    public function sosAlerts(): HasMany
    {
        return $this->hasMany(BookingSosAlert::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function payoutTransactions(): HasMany
    {
        return $this->hasMany(PayoutTransaction::class);
    }

    public function callSessions(): HasMany
    {
        return $this->hasMany(CallSession::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'offer_sent', 'accepted', 'on_the_way']);
    }

    public function canBeRescheduled(): bool
    {
        return in_array($this->status, ['pending', 'offer_sent', 'accepted', 'on_the_way']);
    }

    public function canStart(): bool
    {
        return $this->status === 'on_the_way' || $this->status === 'accepted';
    }

    public function canComplete(): bool
    {
        return $this->status === 'in_progress';
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function parentBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'parent_booking_id');
    }

    public function revisits(): HasMany
    {
        return $this->hasMany(Booking::class, 'parent_booking_id');
    }

    public function breadcrumbs(): HasMany
    {
        return $this->hasMany(BookingTelematicsBreadcrumb::class, 'booking_id')->orderBy('recorded_at', 'asc');
    }

    public function isWarrantyActive(): bool
    {
        return $this->status === 'completed'
            && $this->warranty_status === 'active'
            && $this->warranty_expires_at
            && now()->lte($this->warranty_expires_at);
    }

    public function warrantyDaysRemaining(): int
    {
        if (! $this->isWarrantyActive()) {
            return 0;
        }

        return (int) max(0, now()->diffInDays($this->warranty_expires_at, false));
    }
}
