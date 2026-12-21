<?php

namespace App\Services\Notification\Drivers;

use App\Models\User;
use App\Services\Messaging\Msg91Service;
use App\Services\Notification\Contracts\NotificationDriverInterface;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailNotificationDriver implements NotificationDriverInterface
{
    protected Msg91Service $msg91;

    public function __construct(?Msg91Service $msg91 = null)
    {
        $this->msg91 = $msg91 ?? new Msg91Service;
    }

    public function send(User $user, string $eventType, string $title, string $message, array $payload = []): bool
    {
        if (empty($user->email)) {
            return false;
        }

        $msg91TemplateId = (string) config('services.msg91.email.template_id', '');
        $msg91Domain = (string) config('services.msg91.email.domain', '');

        if ($this->msg91->isConfigured() && ! empty($msg91TemplateId) && ! empty($msg91Domain)) {
            $variables = array_filter([
                'name' => $user->name,
                'title' => $title,
                'message' => $message,
                'event_type' => $eventType,
                'booking_number' => $payload['booking_number'] ?? null,
                'amount' => $payload['amount'] ?? null,
                'otp' => $payload['otp'] ?? null,
            ], fn (mixed $v): bool => is_scalar($v) && $v !== '');

            $result = $this->msg91->sendEmail($user->email, $user->name, $msg91TemplateId, $variables);

            return (bool) ($result['success'] ?? false);
        }

        try {
            // Send email using Laravel's Mail facade
            Mail::raw("Hello {$user->name},\n\n{$message}\n\nThank you for choosing Sakhi Sevak.\nSupport: support@sakhisevak.com", function ($mail) use ($user, $title) {
                $mail->to($user->email, $user->name)
                    ->subject("[Sakhi Sevak] {$title}");
            });

            return true;
        } catch (Exception $e) {
            Log::warning("EmailNotificationDriver: Failed sending email to {$user->email}: ".$e->getMessage());

            return false;
        }
    }
}
