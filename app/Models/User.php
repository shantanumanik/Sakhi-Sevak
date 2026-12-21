<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role', // admin, provider, customer
        'avatar',
        'is_active',
        'is_online',
        'kyc_status', // pending, approved, rejected
        'kyc_rejection_reason',
        'skills',
        'hourly_rate',
        'address',
        'city',
        'state',
        'pincode',
        'latitude',
        'longitude',
        'current_lat',
        'current_lng',
        'last_active_at',
        'wallet_balance',
        'upi_id',
        'bank_account_number',
        'bank_ifsc',
        'bank_beneficiary_name',
        'referral_code',
        'referred_by',
        'membership_plan_id',
        'membership_expires_at',
        'partner_subscription_plan_id',
        'partner_subscription_expires_at',
        'password',
        // Partner Multi-Stage Onboarding & KYC
        'date_of_birth',
        'pan_number',
        'aadhaar_number',
        'pan_card_path',
        'aadhaar_card_path',
        'business_name',
        'experience_years',
        'primary_category_id',
        'business_registration_document',
        'business_address',
        'business_city',
        'business_timings',
        'business_working_days',
        'experience_certificate_path',
        'enrolled_in_training',
        'training_course_name',
        'training_completed',
        'partner_onboarding_step',
        'is_approved',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'membership_expires_at' => 'datetime',
            'partner_subscription_expires_at' => 'datetime',
            'date_of_birth' => 'date',
            'password' => 'hashed',
            'skills' => 'array',
            'is_active' => 'boolean',
            'is_online' => 'boolean',
            'is_approved' => 'boolean',
            'last_active_at' => 'datetime',
            'current_lat' => 'decimal:7',
            'current_lng' => 'decimal:7',
            'enrolled_in_training' => 'boolean',
            'training_completed' => 'boolean',
            'experience_years' => 'integer',
            'partner_onboarding_step' => 'integer',
            'hourly_rate' => 'decimal:2',
            'wallet_balance' => 'decimal:2',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isProvider(): bool
    {
        return $this->role === 'provider';
    }

    public function isPartnerApproved(): bool
    {
        return $this->isProvider() && $this->is_active && ($this->is_approved || $this->kyc_status === 'approved') && $this->kyc_status !== 'rejected';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function hasActiveMembership(): bool
    {
        return ! is_null($this->membership_plan_id) &&
               ! is_null($this->membership_expires_at) &&
               $this->membership_expires_at->isFuture();
    }

    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    public function partnerSubscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(PartnerSubscriptionPlan::class, 'partner_subscription_plan_id');
    }

    public function partnerSubscriptions(): HasMany
    {
        return $this->hasMany(PartnerSubscription::class, 'provider_id');
    }

    public function hasActivePartnerSubscription(): bool
    {
        return ! is_null($this->partner_subscription_plan_id) &&
               ! is_null($this->partner_subscription_expires_at) &&
               $this->partner_subscription_expires_at->isFuture();
    }

    public function activePartnerPlan(): ?PartnerSubscriptionPlan
    {
        if ($this->hasActivePartnerSubscription()) {
            return $this->partnerSubscriptionPlan;
        }

        return null;
    }

    /**
     * Get effective commission rate for this provider (e.g. 0.05 for 5%, 0.00 for 0%, or default 0.15 for 15%).
     */
    public function getEffectiveCommissionRate(): float
    {
        if ($this->hasActivePartnerSubscription() && $this->partnerSubscriptionPlan) {
            return (float) $this->partnerSubscriptionPlan->commission_percentage / 100;
        }

        return 0.15; // Standard 15% platform fee
    }

    /**
     * Get priority score multiplier for dispatch ranking (e.g. 1.25x, 1.5x, 2.0x, or 1.0x).
     */
    public function getDispatchPriorityMultiplier(): float
    {
        if ($this->hasActivePartnerSubscription() && $this->partnerSubscriptionPlan) {
            return (float) $this->partnerSubscriptionPlan->priority_multiplier;
        }

        return 1.0;
    }

    public function customerBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function providerBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'provider_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(BookingOffer::class, 'provider_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'user_id');
    }

    public function reviewsGiven(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'provider_id');
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function serviceSubscriptions(): HasMany
    {
        return $this->hasMany(ServiceSubscription::class, 'customer_id');
    }

    public function assignedServiceSubscriptions(): HasMany
    {
        return $this->hasMany(ServiceSubscription::class, 'provider_id');
    }

    public function kycDocuments(): HasMany
    {
        return $this->hasMany(KycDocument::class, 'user_id');
    }

    public function providerServices(): HasMany
    {
        return $this->hasMany(ProviderService::class, 'provider_id');
    }

    public function offeredServices(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'provider_services', 'provider_id', 'service_id')
            ->withPivot(['id', 'custom_price', 'is_active', 'experience_years', 'notes'])
            ->withTimestamps();
    }

    public function averageRating(): float
    {
        return (float) ($this->reviewsReceived()->avg('rating') ?? 5.0);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function referralRewardsGiven(): HasMany
    {
        return $this->hasMany(ReferralReward::class, 'referrer_id');
    }

    public function referralRewardReceived(): HasOne
    {
        return $this->hasOne(ReferralReward::class, 'referee_id');
    }

    public function ensureReferralCode(): string
    {
        if (! $this->referral_code) {
            $this->referral_code = static::generateUniqueReferralCode($this->name);
            $this->saveQuietly();
        }

        return $this->referral_code;
    }

    public static function generateUniqueReferralCode(string $name = 'SAKHI'): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $name) ?: 'SAKHI', 0, 4));
        do {
            $code = $prefix.rand(1000, 9999);
        } while (static::where('referral_code', $code)->exists());

        return $code;
    }

    public function payoutTransactions(): HasMany
    {
        return $this->hasMany(PayoutTransaction::class, 'provider_id');
    }

    public function maskedPhone(): string
    {
        $phone = preg_replace('/[^0-9]/', '', $this->phone ?? '');
        if (strlen($phone) >= 10) {
            return '+91 ******'.substr($phone, -4);
        }

        return '+91 ******'.substr($phone, -2);
    }
}
