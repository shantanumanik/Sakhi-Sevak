<?php

namespace App\Services\Notification\Drivers;

use App\Models\User;
use App\Services\Messaging\Msg91Service;
use App\Services\Notification\Contracts\NotificationDriverInterface;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsWhatsappNotificationDriver implements NotificationDriverInterface
{
    protected bool $smsEnabled;

    protected bool $whatsappEnabled;

    protected string $endpoint;

    protected string $method;

    protected array $headers;

    protected array $templates;

    protected Msg91Service $msg91;

    public function __construct(?Msg91Service $msg91 = null)
    {
        $config = config('notifications.channels.sms_whatsapp', []);
        $this->smsEnabled = (bool) ($config['sms_enabled'] ?? false);
        $this->whatsappEnabled = (bool) ($config['whatsapp_enabled'] ?? false);
        $this->endpoint = (string) ($config['http_endpoint'] ?? 'https://api.sms-provider.com/v1/send');
        $this->method = strtoupper($config['http_method'] ?? 'POST');
        $this->headers = (array) ($config['headers'] ?? ['Content-Type' => 'application/json']);
        $this->templates = (array) ($config['templates'] ?? []);
        $this->msg91 = $msg91 ?? new Msg91Service;
    }

    public function send(User $user, string $eventType, string $title, string $message, array $payload = []): bool
    {
        // Off by default as required by specification
        if (! $this->smsEnabled && ! $this->whatsappEnabled) {
            Log::info("SmsWhatsappDriver (Disabled): Skipping delivery to {$user->phone} for event [{$eventType}]");

            return true;
        }

        if (empty($user->phone)) {
            Log::warning("SmsWhatsappDriver: No phone number for User #{$user->id}");

            return false;
        }

        // Render template with variable substitutions
        $template = $this->templates[$eventType] ?? $message;
        $renderedMessage = $this->interpolateTemplate($template, array_merge([
            'name' => $user->name,
            'phone' => $user->phone,
        ], $payload));

        if ($this->msg91->isConfigured()) {
            return $this->sendViaMsg91($user, $eventType, $title, $renderedMessage, $payload);
        }

        try {
            $postData = [
                'recipient' => $user->phone,
                'message' => $renderedMessage,
                'type' => $this->whatsappEnabled ? 'whatsapp' : 'sms',
                'event' => $eventType,
                'metadata' => $payload,
            ];

            $response = Http::withHeaders($this->headers)
                ->timeout(10)
                ->send($this->method, $this->endpoint, [
                    'json' => $postData,
                ]);

            if ($response->successful()) {
                Log::info("SmsWhatsappDriver: Dispatched {$postData['type']} to {$user->phone}");

                return true;
            }

            Log::error('SmsWhatsappDriver HTTP Error: '.$response->body());

            return false;
        } catch (Exception $e) {
            Log::error('SmsWhatsappDriver Exception: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Replace {variable} placeholders with actual values
     */
    protected function interpolateTemplate(string $template, array $data): string
    {
        $replace = [];
        foreach ($data as $key => $val) {
            if (is_scalar($val)) {
                $replace['{'.$key.'}'] = (string) $val;
            }
        }

        return strtr($template, $replace);
    }

    /**
     * Dispatch SMS and/or WhatsApp notifications through MSG91 v5 APIs.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function sendViaMsg91(User $user, string $eventType, string $title, string $renderedMessage, array $payload): bool
    {
        $overallSuccess = true;

        if ($this->smsEnabled) {
            $smsTemplateId = (string) (config("services.msg91.sms.templates.{$eventType}") ?: config('services.msg91.sms.default_template_id', ''));
            $smsVars = array_filter([
                'name' => $user->name,
                'title' => $title,
                'message' => $renderedMessage,
                'booking_number' => $payload['booking_number'] ?? null,
                'service_name' => $payload['service_name'] ?? null,
                'provider_name' => $payload['provider_name'] ?? null,
                'scheduled_at' => $payload['scheduled_at'] ?? null,
                'otp' => $payload['otp'] ?? null,
                'amount' => $payload['amount'] ?? null,
                'VAR1' => $payload['booking_number'] ?? $user->name,
                'VAR2' => $payload['otp'] ?? $payload['scheduled_at'] ?? $renderedMessage,
            ], fn (mixed $v): bool => is_scalar($v) && $v !== '');

            $smsRes = $this->msg91->sendSms((string) $user->phone, $smsTemplateId, $smsVars);
            $overallSuccess = $overallSuccess && (bool) ($smsRes['success'] ?? false);
        }

        if ($this->whatsappEnabled) {
            $waTemplate = (string) (config("services.msg91.whatsapp.templates.{$eventType}") ?: config('services.msg91.whatsapp.default_template', ''));
            $components = [
                'body_1' => ['type' => 'text', 'value' => $user->name],
                'body_2' => ['type' => 'text', 'value' => $renderedMessage],
            ];

            $waRes = $this->msg91->sendWhatsAppTemplate((string) $user->phone, $waTemplate, $components);
            $overallSuccess = $overallSuccess && (bool) ($waRes['success'] ?? false);
        }

        return $overallSuccess;
    }
}
