<?php

namespace App\Services\Notification\Contracts;

use App\Models\User;

interface NotificationDriverInterface
{
    /**
     * Send notification to user
     *
     * @param  array  $payload  Additional contextual data (booking_id, amount, otp, url, etc.)
     */
    public function send(User $user, string $eventType, string $title, string $message, array $payload = []): bool;
}
