<?php

namespace App\Services\Notification\Drivers;

use App\Models\User;
use App\Services\Notification\Contracts\NotificationDriverInterface;
use Illuminate\Support\Facades\Log;

class LogNotificationDriver implements NotificationDriverInterface
{
    public function send(User $user, string $eventType, string $title, string $message, array $payload = []): bool
    {
        Log::info("[Notification:{$eventType}] User #{$user->id} ({$user->name}, {$user->email}): {$title} - {$message}", [
            'user_id' => $user->id,
            'role' => $user->role,
            'event' => $eventType,
            'payload' => $payload,
        ]);

        return true;
    }
}
