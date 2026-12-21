<?php

namespace App\Services\Cron;

use App\Models\Booking;
use App\Models\BookingOffer;
use App\Models\CronLog;
use App\Models\ServiceSubscription;
use App\Services\Notification\NotificationService;

class CronService
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Run all scheduled background maintenance tasks
     */
    public function runAll(): array
    {
        $results = [
            'offer_timeouts' => $this->handleOfferTimeouts(),
            'reminders_24h' => $this->handle24hReminders(),
            'reminders_1h' => $this->handle1hReminders(),
            'auto_cancel_unpaid' => $this->handleAutoCancelUnpaidBookings(),
            'stale_otp_cleanup' => $this->handleStaleOtpCleanup(),
            'recurring_subscriptions' => $this->handleRecurringSubscriptions(),
        ];

        CronLog::create([
            'task_name' => 'sakhisevak_all_cron',
            'items_processed' => array_sum(array_column($results, 'count')),
            'status' => 'success',
            'details' => $results,
            'executed_at' => now(),
        ]);

        return $results;
    }

    /**
     * 1. Check for expired booking offers
     */
    public function handleOfferTimeouts(): array
    {
        $expiredOffers = BookingOffer::with(['booking', 'provider'])
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expiredOffers as $offer) {
            $offer->update([
                'status' => 'expired',
                'responded_at' => now(),
            ]);

            // If the booking still has status 'offer_sent' and no accepted offer, revert to pending
            $booking = $offer->booking;
            if ($booking && $booking->status === 'offer_sent') {
                $hasOtherPendingOffers = BookingOffer::where('booking_id', $booking->id)
                    ->where('status', 'pending')
                    ->exists();

                if (! $hasOtherPendingOffers) {
                    $booking->update([
                        'status' => 'pending',
                        'provider_id' => null,
                    ]);
                }
            }
            $count++;
        }

        return ['count' => $count, 'message' => "Expired {$count} timed-out offers."];
    }

    /**
     * 2. Send 24-hour service reminders
     */
    public function handle24hReminders(): array
    {
        $bookings = Booking::with(['service', 'customer', 'provider'])
            ->whereIn('status', ['accepted'])
            ->where('reminder_24h_sent', false)
            ->where('scheduled_at', '>', now()->addHour())
            ->where('scheduled_at', '<=', now()->addHours(24))
            ->get();

        $count = 0;
        foreach ($bookings as $booking) {
            $this->notificationService->notifyReminder($booking, '24h');
            $booking->update(['reminder_24h_sent' => true]);
            $count++;
        }

        return ['count' => $count, 'message' => "Dispatched {$count} 24-hour service reminders."];
    }

    /**
     * 3. Send 1-hour service reminders
     */
    public function handle1hReminders(): array
    {
        $bookings = Booking::with(['service', 'customer', 'provider'])
            ->whereIn('status', ['accepted', 'on_the_way'])
            ->where('reminder_1h_sent', false)
            ->where('scheduled_at', '>', now())
            ->where('scheduled_at', '<=', now()->addHour())
            ->get();

        $count = 0;
        foreach ($bookings as $booking) {
            $this->notificationService->notifyReminder($booking, '1h');
            $booking->update(['reminder_1h_sent' => true]);
            $count++;
        }

        return ['count' => $count, 'message' => "Dispatched {$count} 1-hour service reminders."];
    }

    /**
     * 4. Auto-cancel unpaid online bookings exceeding payment window (30 mins)
     */
    public function handleAutoCancelUnpaidBookings(): array
    {
        $staleBookings = Booking::with(['customer', 'service'])
            ->where('payment_mode', 'online')
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes(30))
            ->get();

        $count = 0;
        foreach ($staleBookings as $booking) {
            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Auto-cancelled due to payment timeout (30 minutes exceeded)',
            ]);

            $this->notificationService->notifyBookingCancelled(
                $booking,
                'Payment was not completed within the 30-minute reservation window.'
            );

            $count++;
        }

        return ['count' => $count, 'message' => "Auto-cancelled {$count} unpaid online bookings."];
    }

    /**
     * 5. Clean up stale / unverified OTPs
     */
    public function handleStaleOtpCleanup(): array
    {
        $count = Booking::whereIn('status', ['cancelled', 'refunded'])
            ->whereNotNull('start_otp')
            ->whereNull('otp_verified_at')
            ->where('created_at', '<', now()->subHours(12))
            ->update(['start_otp' => null]);

        return ['count' => $count, 'message' => "Purged {$count} stale unverified OTPs."];
    }

    /**
     * 6. Automatically generate upcoming recurring subscription visits (within 48 hours)
     */
    public function handleRecurringSubscriptions(): array
    {
        $subscriptions = ServiceSubscription::where('status', 'active')
            ->whereNotNull('next_visit_date')
            ->where('next_visit_date', '<=', now()->addDays(2)->toDateString())
            ->where(function ($query) {
                $query->whereNull('total_visits_planned')
                    ->orWhereColumn('total_visits_completed', '<', 'total_visits_planned');
            })
            ->get();

        $generated = 0;
        foreach ($subscriptions as $sub) {
            $alreadyGenerated = Booking::where('service_subscription_id', $sub->id)
                ->whereDate('scheduled_at', $sub->next_visit_date)
                ->exists();

            if (! $alreadyGenerated) {
                $booking = $sub->generateNextBookingVisit();
                if ($booking) {
                    $generated++;
                }
            }
        }

        return ['count' => $generated, 'message' => "Generated {$generated} recurring subscription visits."];
    }
}
