<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * MSG91 v5 API client covering OTP, Flow SMS, WhatsApp Templates, and Transactional Email.
 */
class Msg91Service
{
    public function isConfigured(): bool
    {
        return (bool) config('services.msg91.enabled', false)
            && ! empty(config('services.msg91.authkey'));
    }

    public function isOtpConfigured(): bool
    {
        return $this->isConfigured()
            && ! empty(config('services.msg91.otp.template_id'));
    }

    /**
     * Normalize mobile numbers to international digits without leading '+' (defaults 10-digit numbers to India 91).
     */
    public function normalizeMobile(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '91'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Send OTP via MSG91 SendOTP API (POST /api/v5/otp).
     *
     * @param  array<string, scalar>  $params
     * @return array<string, mixed>
     */
    public function sendOtp(string $phone, array $params = [], ?string $templateId = null): array
    {
        $mobile = $this->normalizeMobile($phone);
        $resolvedTemplateId = $templateId ?? (string) config('services.msg91.otp.template_id', '');

        if (! $this->isOtpConfigured()) {
            Log::info("Msg91Service (Simulated SendOTP): mobile={$mobile}");

            return [
                'success' => true,
                'simulated' => true,
                'type' => 'success',
                'message' => 'OTP simulated (MSG91 credentials/template not configured).',
                'mobile' => $mobile,
            ];
        }

        try {
            $query = array_filter([
                'template_id' => $resolvedTemplateId,
                'mobile' => $mobile,
                'otp_length' => config('services.msg91.otp.length', 4),
                'otp_expiry' => config('services.msg91.otp.expiry', 15),
            ], fn (mixed $v): bool => $v !== null && $v !== '');

            $url = $this->baseUrl().'/otp?'.http_build_query($query);

            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post($url, $params);

            $json = $response->json() ?? [];
            $isSuccess = $response->successful() && (($json['type'] ?? '') === 'success');

            if (! $isSuccess) {
                Log::warning('Msg91Service SendOTP failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return [
                'success' => $isSuccess,
                'simulated' => false,
                'type' => $json['type'] ?? ($isSuccess ? 'success' : 'error'),
                'message' => $json['message'] ?? ($isSuccess ? 'OTP sent' : 'Failed to send OTP'),
                'request_id' => $json['request_id'] ?? null,
                'mobile' => $mobile,
            ];
        } catch (Throwable $e) {
            Log::error('Msg91Service SendOTP exception: '.$e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'type' => 'error',
                'message' => $e->getMessage(),
                'mobile' => $mobile,
            ];
        }
    }

    /**
     * Verify OTP via MSG91 Verify OTP API (GET /api/v5/otp/verify).
     *
     * @return array<string, mixed>
     */
    public function verifyOtp(string $phone, string $otp): array
    {
        $mobile = $this->normalizeMobile($phone);

        if (! $this->isOtpConfigured()) {
            $isValid = $otp === '1234';
            Log::info("Msg91Service (Simulated VerifyOTP): mobile={$mobile}, valid=".($isValid ? 'true' : 'false'));

            return [
                'success' => $isValid,
                'simulated' => true,
                'type' => $isValid ? 'success' : 'error',
                'message' => $isValid ? 'OTP verified success (simulated)' : 'Invalid OTP. Use 1234 in sandbox mode.',
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->get($this->baseUrl().'/otp/verify', [
                    'otp' => $otp,
                    'mobile' => $mobile,
                ]);

            $json = $response->json() ?? [];
            // MSG91 returns HTTP 200 with {"type":"error","message":"OTP not match"} on bad codes.
            $isSuccess = $response->successful() && (($json['type'] ?? '') === 'success');

            return [
                'success' => $isSuccess,
                'simulated' => false,
                'type' => $json['type'] ?? 'error',
                'message' => $json['message'] ?? ($isSuccess ? 'OTP verified' : 'OTP verification failed'),
            ];
        } catch (Throwable $e) {
            Log::error('Msg91Service VerifyOTP exception: '.$e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'type' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Resend OTP via MSG91 Retry OTP API (GET /api/v5/otp/retry).
     *
     * @return array<string, mixed>
     */
    public function resendOtp(string $phone, string $retryType = 'text'): array
    {
        $mobile = $this->normalizeMobile($phone);
        $channel = in_array($retryType, ['text', 'voice'], true) ? $retryType : 'text';

        if (! $this->isOtpConfigured()) {
            Log::info("Msg91Service (Simulated ResendOTP): mobile={$mobile}, retrytype={$channel}");

            return [
                'success' => true,
                'simulated' => true,
                'type' => 'success',
                'message' => "OTP resent via {$channel} (simulated).",
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->get($this->baseUrl().'/otp/retry', [
                    'authkey' => (string) config('services.msg91.authkey'),
                    'retrytype' => $channel,
                    'mobile' => $mobile,
                ]);

            $json = $response->json() ?? [];
            $isSuccess = $response->successful() && (($json['type'] ?? '') === 'success');

            return [
                'success' => $isSuccess,
                'simulated' => false,
                'type' => $json['type'] ?? 'error',
                'message' => $json['message'] ?? ($isSuccess ? 'OTP resent' : 'Failed to resend OTP'),
            ];
        } catch (Throwable $e) {
            Log::error('Msg91Service ResendOTP exception: '.$e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'type' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send Transactional Flow SMS via MSG91 Flow API (POST /api/v5/flow).
     *
     * @param  array<string, scalar>  $variables
     * @return array<string, mixed>
     */
    public function sendSms(string $phone, string $templateId, array $variables = []): array
    {
        $mobile = $this->normalizeMobile($phone);

        if (! $this->isConfigured() || empty($templateId)) {
            Log::info("Msg91Service (Simulated Flow SMS): mobile={$mobile}, template={$templateId}");

            return [
                'success' => true,
                'simulated' => true,
                'type' => 'success',
                'message' => 'Flow SMS simulated.',
            ];
        }

        try {
            $recipient = array_merge(['mobiles' => $mobile], $variables);
            $payload = [
                'template_id' => $templateId,
                'short_url' => '0',
                'recipients' => [$recipient],
            ];

            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post($this->baseUrl().'/flow', $payload);

            $json = $response->json() ?? [];
            $isSuccess = $response->successful() && (($json['type'] ?? '') !== 'error');

            if (! $isSuccess) {
                Log::warning('Msg91Service Flow SMS failed', ['body' => $response->body()]);
            }

            return [
                'success' => $isSuccess,
                'simulated' => false,
                'type' => $json['type'] ?? ($isSuccess ? 'success' : 'error'),
                'message' => $json['message'] ?? 'SMS dispatched',
                'request_id' => $json['request_id'] ?? null,
            ];
        } catch (Throwable $e) {
            Log::error('Msg91Service Flow SMS exception: '.$e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'type' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send WhatsApp Template message via MSG91 Outbound Bulk API (POST /api/v5/whatsapp/whatsapp-outbound-message/bulk/).
     *
     * @param  array<string, array{type: string, value: string}>  $components
     * @return array<string, mixed>
     */
    public function sendWhatsAppTemplate(string $phone, string $templateName, array $components = [], ?string $languageCode = null): array
    {
        $mobile = $this->normalizeMobile($phone);
        $integratedNumber = (string) config('services.msg91.whatsapp.integrated_number', '');

        if (! $this->isConfigured() || empty($integratedNumber) || empty($templateName)) {
            Log::info("Msg91Service (Simulated WhatsApp): mobile={$mobile}, template={$templateName}");

            return [
                'success' => true,
                'simulated' => true,
                'type' => 'success',
                'message' => 'WhatsApp template simulated.',
            ];
        }

        try {
            $payload = [
                'integrated_number' => $integratedNumber,
                'content_type' => 'template',
                'payload' => [
                    'type' => 'template',
                    'template' => [
                        'name' => $templateName,
                        'language' => [
                            'code' => $languageCode ?? (string) config('services.msg91.whatsapp.language', 'en'),
                            'policy' => 'deterministic',
                        ],
                        'to_and_components' => [
                            [
                                'to' => [$mobile],
                                'components' => $components,
                            ],
                        ],
                    ],
                ],
            ];

            $namespace = (string) config('services.msg91.whatsapp.namespace', '');
            if (! empty($namespace)) {
                $payload['payload']['template']['namespace'] = $namespace;
            }

            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post($this->baseUrl().'/whatsapp/whatsapp-outbound-message/bulk/', $payload);

            $json = $response->json() ?? [];
            $isSuccess = $response->successful() && (($json['status'] ?? '') !== 'fail');

            if (! $isSuccess) {
                Log::warning('Msg91Service WhatsApp failed', ['body' => $response->body()]);
            }

            return [
                'success' => $isSuccess,
                'simulated' => false,
                'data' => $json,
            ];
        } catch (Throwable $e) {
            Log::error('Msg91Service WhatsApp exception: '.$e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'type' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send Transactional Email via MSG91 Email API (POST /api/v5/email/send).
     *
     * @param  array<string, scalar>  $variables
     * @return array<string, mixed>
     */
    public function sendEmail(string $toEmail, string $toName, string $templateId, array $variables = []): array
    {
        $domain = (string) config('services.msg91.email.domain', '');

        if (! $this->isConfigured() || empty($templateId) || empty($domain)) {
            Log::info("Msg91Service (Simulated Email): to={$toEmail}, template={$templateId}");

            return [
                'success' => true,
                'simulated' => true,
                'type' => 'success',
                'message' => 'Email simulated.',
            ];
        }

        try {
            $payload = [
                'recipients' => [
                    [
                        'to' => [
                            [
                                'name' => $toName,
                                'email' => $toEmail,
                            ],
                        ],
                        'variables' => $variables,
                    ],
                ],
                'from' => [
                    'name' => (string) config('services.msg91.email.from_name', 'Sakhi Sevak Home Services'),
                    'email' => (string) config('services.msg91.email.from_email', 'no-reply@sakhisevak.com'),
                ],
                'domain' => $domain,
                'template_id' => $templateId,
            ];

            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post($this->baseUrl().'/email/send', $payload);

            $json = $response->json() ?? [];
            $isSuccess = $response->successful() && (($json['status'] ?? '') !== 'fail');

            if (! $isSuccess) {
                Log::warning('Msg91Service Email failed', ['body' => $response->body()]);
            }

            return [
                'success' => $isSuccess,
                'simulated' => false,
                'data' => $json,
            ];
        } catch (Throwable $e) {
            Log::error('Msg91Service Email exception: '.$e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'type' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function baseUrl(): string
    {
        return rtrim((string) config('services.msg91.base_url', 'https://control.msg91.com/api/v5'), '/');
    }

    /**
     * @return array<string, string>
     */
    protected function headers(): array
    {
        return [
            'authkey' => (string) config('services.msg91.authkey', ''),
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ];
    }
}
