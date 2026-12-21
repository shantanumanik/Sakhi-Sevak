<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingOffer;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Support\Facades\Schema;

class BookingDispatchService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Dispatch booking offers to matching active technicians.
     */
    public function dispatchOffers(Booking $booking): void
    {
        if (in_array($booking->status, ['accepted', 'on_the_way', 'in_progress', 'completed', 'cancelled', 'refunded'])) {
            return;
        }

        $categorySlug = $booking->service->category->slug ?? null;

        $providers = User::where('role', 'provider')
            ->where('is_active', true)
            ->where('kyc_status', 'approved')
            ->get();

        $hasProviderServices = Schema::hasTable('provider_services');

        $matchingProviders = $providers->filter(function ($p) use ($categorySlug, $booking, $hasProviderServices) {
            if ($hasProviderServices) {
                try {
                    $providerService = $p->providerServices()->where('service_id', $booking->service_id)->first();
                    if ($providerService) {
                        return (bool) $providerService->is_active;
                    }
                } catch (\Throwable $e) {
                    // Fallback to skills check below
                }
            }

            if (empty($p->skills)) {
                return true;
            }

            return in_array($categorySlug, $p->skills) || in_array('general', $p->skills);
        });

        if ($matchingProviders->isEmpty()) {
            $matchingProviders = $providers->reject(function ($p) use ($booking, $hasProviderServices) {
                if ($hasProviderServices) {
                    try {
                        $ps = $p->providerServices()->where('service_id', $booking->service_id)->first();

                        return $ps && ! $ps->is_active;
                    } catch (\Throwable $e) {
                        return false;
                    }
                }

                return false;
            });
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes(15);

        foreach ($matchingProviders->take(3) as $provider) {
            $existingOffer = BookingOffer::where('booking_id', $booking->id)
                ->where('provider_id', $provider->id)
                ->where('status', 'pending')
                ->where('expires_at', '>', $now)
                ->first();

            if (! $existingOffer) {
                BookingOffer::create([
                    'booking_id' => $booking->id,
                    'provider_id' => $provider->id,
                    'status' => 'pending',
                    'sent_at' => $now,
                    'expires_at' => $expiresAt,
                ]);

                $this->notificationService->notifyOfferSent($booking, $provider, 15);
            }
        }

        if ($matchingProviders->isNotEmpty()) {
            $booking->update([
                'status' => 'offer_sent',
                'offer_sent_at' => $now,
                'offer_expires_at' => $expiresAt,
            ]);
        }
    }
}
