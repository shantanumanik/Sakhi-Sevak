<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\BookingOffer;
use App\Models\User;

class BookingPolicy
{
    /**
     * Determine whether the user can view the booking.
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCustomer() && $booking->customer_id === $user->id) {
            return true;
        }

        if ($user->isProvider()) {
            if ($booking->provider_id === $user->id) {
                return true;
            }

            // Can view if provider has an active offer for this booking
            return BookingOffer::where('booking_id', $booking->id)
                ->where('provider_id', $user->id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can cancel the booking.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCustomer() && $booking->customer_id === $user->id) {
            return $booking->canBeCancelled();
        }

        return false;
    }

    /**
     * Determine whether the provider can update booking execution status.
     */
    public function updateStatus(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isProvider() && $booking->provider_id === $user->id;
    }
}
