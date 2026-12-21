<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_number',
        'customer_id',
        'provider_id',
        'service_id',
        'frequency',
        'custom_days',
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
        'starts_at',
        'ends_at',
        'next_visit_date',
        'price_per_visit',
        'discount_percentage',
        'total_visits_planned',
        'total_visits_completed',
        'total_amount',
        'status',
        'payment_mode',
        'payment_status',
        'notes',
        'paused_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'next_visit_date' => 'datetime',
            'paused_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'custom_days' => 'array',
            'price_per_visit' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'total_visits_planned' => 'integer',
            'total_visits_completed' => 'integer',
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

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->orderBy('scheduled_at', 'asc');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function pause(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $this->update([
            'status' => 'paused',
            'paused_at' => now(),
        ]);

        return true;
    }

    public function resume(): bool
    {
        if ($this->status !== 'paused') {
            return false;
        }

        $nextDate = $this->calculateNextVisitDate(now());

        $this->update([
            'status' => 'active',
            'paused_at' => null,
            'next_visit_date' => $nextDate,
        ]);

        return true;
    }

    public function cancel(?string $reason = null): bool
    {
        if ($this->status === 'cancelled' || $this->status === 'completed') {
            return false;
        }

        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        return true;
    }

    /**
     * Compute the next visit date based on frequency and schedule.
     */
    public function calculateNextVisitDate(?Carbon $from = null): Carbon
    {
        $base = $from ? $from->copy() : ($this->next_visit_date ? $this->next_visit_date->copy() : $this->starts_at->copy());

        return match ($this->frequency) {
            'weekly' => $base->addWeek(),
            'biweekly' => $base->addWeeks(2),
            'monthly' => $base->addMonth(),
            'custom' => $this->calculateNextCustomDate($base),
            default => $base->addWeek(),
        };
    }

    protected function calculateNextCustomDate(Carbon $base): Carbon
    {
        $customDays = is_array($this->custom_days) ? array_map('strtolower', $this->custom_days) : ['monday', 'wednesday', 'friday'];
        if (empty($customDays)) {
            return $base->addDays(2);
        }

        $candidate = $base->copy()->addDay();
        for ($i = 0; $i < 7; $i++) {
            $dayName = strtolower($candidate->format('l'));
            if (in_array($dayName, $customDays, true)) {
                return $candidate;
            }
            $candidate->addDay();
        }

        return $base->addDays(2);
    }

    /**
     * Generate child Booking instance for the upcoming visit date.
     */
    public function generateNextBookingVisit(): ?Booking
    {
        if (! $this->isActive()) {
            return null;
        }

        if ($this->total_visits_completed >= $this->total_visits_planned) {
            $this->update(['status' => 'completed']);

            return null;
        }

        $visitDate = $this->next_visit_date ?: $this->starts_at;
        $sequence = max((int) $this->total_visits_completed, $this->bookings()->count()) + 1;

        $booking = Booking::create([
            'booking_number' => 'BK-SUB-'.strtoupper(substr(uniqid(), -6)),
            'customer_id' => $this->customer_id,
            'provider_id' => $this->provider_id,
            'service_id' => $this->service_id,
            'service_subscription_id' => $this->id,
            'visit_sequence' => $sequence,
            'status' => $this->provider_id ? 'accepted' : 'pending',
            'scheduled_at' => $visitDate,
            'time_slot' => $this->time_slot,
            'address' => $this->address,
            'house_flat_no' => $this->house_flat_no,
            'landmark' => $this->landmark,
            'address_label' => $this->address_label,
            'city' => $this->city,
            'state' => $this->state,
            'pincode' => $this->pincode,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'service_amount' => $this->price_per_visit,
            'total_amount' => $this->price_per_visit,
            'payment_mode' => $this->payment_mode,
            'payment_status' => $this->payment_status === 'paid' ? 'paid' : 'pending',
            'notes' => "[Recurring Subscription Visit {$sequence}/{$this->total_visits_planned}] ".($this->notes ?? ''),
            'start_otp' => str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
        ]);

        // Advance next visit date
        $this->update([
            'next_visit_date' => $this->calculateNextVisitDate($visitDate),
        ]);

        return $booking;
    }
}
