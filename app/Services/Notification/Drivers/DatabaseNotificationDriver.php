<?php

namespace App\Services\Notification\Drivers;

use App\Models\Notification;
use App\Models\User;
use App\Services\Notification\Contracts\NotificationDriverInterface;
use Exception;
use Illuminate\Support\Facades\Log;

class DatabaseNotificationDriver implements NotificationDriverInterface
{
    public function send(User $user, string $eventType, string $title, string $message, array $payload = []): bool
    {
        try {
            Notification::create([
                'user_id' => $user->id,
                'type' => $eventType,
                'title' => $title,
                'message' => $message,
                'action_url' => $payload['action_url'] ?? null,
                'icon' => $payload['icon'] ?? 'bell',
                'metadata' => $payload,
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('DatabaseNotificationDriver error: '.$e->getMessage());

            return false;
        }
    }
}
