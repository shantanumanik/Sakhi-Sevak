<?php

namespace App\Services\Notification;

use App\Models\Booking;
use App\Models\User;
use App\Services\Notification\Contracts\NotificationDriverInterface;
use App\Services\Notification\Drivers\DatabaseNotificationDriver;
use App\Services\Notification\Drivers\EmailNotificationDriver;
use App\Services\Notification\Drivers\LogNotificationDriver;
use App\Services\Notification\Drivers\SmsWhatsappNotificationDriver;

class NotificationService
{
    /**
     * @var array<string, NotificationDriverInterface>
     */
    protected array $drivers = [];

    public function __construct()
    {
        $this->registerDrivers();
    }

    protected function registerDrivers(): void
    {
        $this->drivers['database'] = new DatabaseNotificationDriver;
        $this->drivers['log'] = new LogNotificationDriver;
        $this->drivers['email'] = new EmailNotificationDriver;
        $this->drivers['sms_whatsapp'] = new SmsWhatsappNotificationDriver;
    }

    /**
     * Dispatch notification to a user across all enabled drivers
     */
    public function notify(User $user, string $eventType, string $title, string $message, array $payload = []): void
    {
        $enabledDrivers = config('notifications.enabled_drivers', ['database', 'log']);

        foreach ($enabledDrivers as $driverName) {
            $driverName = trim($driverName);
            if (isset($this->drivers[$driverName])) {
                $this->drivers[$driverName]->send($user, $eventType, $title, $message, $payload);
            }
        }
    }

    /**
     * Booking State Machine Transition Notifications
     */

    // 1. Offer sent to Provider
    public function notifyOfferSent(Booking $booking, User $provider, int $timeoutMinutes = 15): void
    {
        $title = "New Service Request Available (#{$booking->booking_number})";
        $message = "You have a new request for {$booking->service->name} scheduled on ".$booking->scheduled_at->format('d M, h:i A').". Respond within {$timeoutMinutes} mins.";
        $payload = [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'service_name' => $booking->service->name,
            'scheduled_at' => $booking->scheduled_at->format('d M, h:i A'),
            'address' => $booking->address,
            'amount' => $booking->total_amount,
            'action_url' => '/provider/offers',
            'icon' => 'bell',
            'channel_id' => 'booking_dispatch_urgent',
            'sound' => 'loud_dispatch_alarm.mp3',
            'priority' => 'high',
            'vibrate' => [0, 500, 200, 500, 200, 1000],
            'timeout_seconds' => $timeoutMinutes * 60,
        ];

        $this->notify($provider, 'booking_offer', $title, $message, $payload);
    }

    // 2. Offer accepted by Provider -> Notify Customer
    public function notifyOfferAccepted(Booking $booking): void
    {
        $customer = $booking->customer;
        $provider = $booking->provider;

        $title = "Technician Assigned for #{$booking->booking_number}";
        $message = "{$provider->name} has accepted your booking for {$booking->service->name}. Scheduled for ".$booking->scheduled_at->format('d M, h:i A').'.';
        $payload = [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'service_name' => $booking->service->name,
            'provider_name' => $provider->name,
            'scheduled_at' => $booking->scheduled_at->format('d M, h:i A'),
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'check-circle',
        ];

        $this->notify($customer, 'offer_accepted', $title, $message, $payload);
    }

    // 3. Provider is On The Way -> Notify Customer with OTP
    public function notifyProviderOnTheWay(Booking $booking): void
    {
        $customer = $booking->customer;
        $provider = $booking->provider;

        $title = 'Technician is On The Way!';
        $message = "{$provider->name} is on the way to your location for #{$booking->booking_number}. Please share start OTP [{$booking->start_otp}] when technician arrives.";
        $payload = [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'provider_name' => $provider->name,
            'otp' => $booking->start_otp,
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'truck',
        ];

        $this->notify($customer, 'provider_on_the_way', $title, $message, $payload);
    }

    // 4. Service Started (OTP verified) -> Notify Customer
    public function notifyServiceStarted(Booking $booking): void
    {
        $customer = $booking->customer;

        $title = "Service In Progress (#{$booking->booking_number})";
        $message = "Your service for {$booking->service->name} has officially started.";
        $payload = [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'service_name' => $booking->service->name,
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'play',
        ];

        $this->notify($customer, 'service_started', $title, $message, $payload);
    }

    // 5. Service Completed -> Notify Customer (Payment receipt/review prompt) & Provider (Earnings)
    public function notifyServiceCompleted(Booking $booking): void
    {
        $customer = $booking->customer;
        $provider = $booking->provider;

        // Notify Customer
        $titleCustomer = "Service Completed (#{$booking->booking_number})";
        $messageCustomer = "Your {$booking->service->name} service is completed. Total: Rs.{$booking->total_amount}. Please leave a rating.";
        $this->notify($customer, 'service_completed', $titleCustomer, $messageCustomer, [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'amount' => $booking->total_amount,
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'check',
        ]);

        // Notify Provider
        if ($provider) {
            $titleProvider = "Job Completed (#{$booking->booking_number})";
            $messageProvider = "Great work! Job #{$booking->booking_number} marked completed. Earnings credited to your wallet.";
            $this->notify($provider, 'service_completed', $titleProvider, $messageProvider, [
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'amount' => $booking->total_amount,
                'action_url' => "/provider/jobs/{$booking->id}",
                'icon' => 'cash',
            ]);
        }
    }

    // 6. Booking Cancelled -> Notify Customer & Provider
    public function notifyBookingCancelled(Booking $booking, string $reason): void
    {
        $customer = $booking->customer;
        $provider = $booking->provider;

        $title = "Booking Cancelled (#{$booking->booking_number})";
        $message = "Booking #{$booking->booking_number} was cancelled. Reason: {$reason}";

        $this->notify($customer, 'booking_cancelled', $title, $message, [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'reason' => $reason,
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'x-circle',
        ]);

        if ($provider) {
            $this->notify($provider, 'booking_cancelled', $title, $message, [
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'reason' => $reason,
                'action_url' => '/provider/jobs',
                'icon' => 'x-circle',
            ]);
        }
    }

    // 7. Booking Refund Processed
    public function notifyBookingRefunded(Booking $booking, float $amount): void
    {
        $customer = $booking->customer;

        $title = "Refund Processed (#{$booking->booking_number})";
        $message = "A refund of Rs.{$amount} has been successfully processed for booking #{$booking->booking_number}.";

        $this->notify($customer, 'booking_refunded', $title, $message, [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'amount' => $amount,
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'arrow-uturn-left',
        ]);
    }

    // 8. Service Reminder (24h / 1h)
    public function notifyReminder(Booking $booking, string $type): void
    {
        $customer = $booking->customer;
        $provider = $booking->provider;

        $timeText = $type === '24h' ? 'tomorrow at '.$booking->scheduled_at->format('h:i A') : 'in 1 hour';
        $title = 'Service Appointment Reminder';
        $message = "Your {$booking->service->name} appointment (#{$booking->booking_number}) is scheduled for {$timeText}.";

        $this->notify($customer, "reminder_{$type}", $title, $message, [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'scheduled_at' => $booking->scheduled_at->format('d M, h:i A'),
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'clock',
        ]);

        if ($provider) {
            $this->notify($provider, "reminder_{$type}", 'Job Appointment Reminder', "Your assigned job #{$booking->booking_number} is scheduled for {$timeText}.", [
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'scheduled_at' => $booking->scheduled_at->format('d M, h:i A'),
                'action_url' => "/provider/jobs/{$booking->id}",
                'icon' => 'clock',
            ]);
        }
    }

    // 9. Add-on Requested by Technician
    public function notifyAddonRequested(Booking $booking, string $title, float $amount): void
    {
        $customer = $booking->customer;
        $notifTitle = "Extra Scope / Part Approval Requested (#{$booking->booking_number})";
        $message = "Technician requested extra part/labour: '{$title}' for Rs.{$amount}. Please review and approve in your app.";

        $this->notify($customer, 'addon_requested', $notifTitle, $message, [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'addon_title' => $title,
            'amount' => $amount,
            'action_url' => "/customer/bookings/{$booking->id}",
            'icon' => 'plus-circle',
        ]);
    }

    // 10. Add-on Response from Customer
    public function notifyAddonResponded(Booking $booking, string $title, string $action): void
    {
        $provider = $booking->provider;
        if (! $provider) {
            return;
        }

        $notifTitle = "Customer {$action}ed Add-on (#{$booking->booking_number})";
        $message = "Customer has {$action}ed the requested item: '{$title}'.";

        $this->notify($provider, 'addon_responded', $notifTitle, $message, [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'addon_title' => $title,
            'action' => $action,
            'action_url' => "/provider/jobs/{$booking->id}",
            'icon' => $action === 'approved' ? 'check-circle' : 'x-circle',
        ]);
    }

    /**
     * Send general or push notification
     */
    public function sendPushNotification(User $user, string $title, string $message, array $payload = []): void
    {
        $this->notify($user, $payload['type'] ?? 'general', $title, $message, $payload);
    }

    /**
     * Notify user of credited referral reward
     */
    public function notifyReferralReward(User $user, float $amount, string $friendName, bool $isReferrer): void
    {
        $title = $isReferrer ? 'Referral Cashback Credited! 🎉' : 'Welcome Referral Cashback! 🎉';
        $message = $isReferrer
            ? "Rs.{$amount} has been credited to your Sakhi wallet as {$friendName} completed their first service!"
            : "Rs.{$amount} has been credited to your Sakhi wallet for your first completed service!";

        $this->notify($user, 'referral_credit', $title, $message, [
            'amount' => $amount,
            'type' => 'referral_credit',
            'action_url' => '/wallet',
            'icon' => 'gift',
        ]);
    }

    /**
     * Notify provider of free warranty revisit
     */
    public function notifyWarrantyRevisit(Booking $booking, Booking $revisitBooking): void
    {
        if ($booking->provider) {
            $title = "Free Warranty Revisit Scheduled (#{$revisitBooking->booking_number})";
            $message = "Customer requested a 30-day warranty revisit for booking #{$booking->booking_number}. Reason: {$revisitBooking->revisit_reason}";

            $this->notify($booking->provider, 'warranty_revisit', $title, $message, [
                'booking_id' => $revisitBooking->id,
                'parent_booking_id' => $booking->id,
                'revisit_reason' => $revisitBooking->revisit_reason,
                'action_url' => "/provider/jobs/{$revisitBooking->id}",
                'icon' => 'shield-check',
            ]);
        }
    }
}
