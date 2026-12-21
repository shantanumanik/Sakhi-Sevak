<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID', 'rzp_test_placeholder_key'),
        'key_secret' => env('RAZORPAY_KEY_SECRET', 'rzp_test_placeholder_secret'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', 'rzp_test_webhook_secret'),
    ],

    'cron_token' => env('CRON_TOKEN', 'sakhisevak_cron_token_2026'),

    'msg91' => [
        'enabled' => env('MSG91_ENABLED', false),
        'authkey' => env('MSG91_AUTHKEY', ''),
        'base_url' => env('MSG91_BASE_URL', 'https://control.msg91.com/api/v5'),
        'otp' => [
            'template_id' => env('MSG91_OTP_TEMPLATE_ID', ''),
            'length' => (int) env('MSG91_OTP_LENGTH', 4),
            'expiry' => (int) env('MSG91_OTP_EXPIRY', 15),
        ],
        'sms' => [
            'sender_id' => env('MSG91_SMS_SENDER_ID', ''),
            'default_template_id' => env('MSG91_SMS_TEMPLATE_ID', ''),
            'templates' => [
                'booking_offer' => env('MSG91_SMS_TPL_BOOKING_OFFER', env('MSG91_SMS_TEMPLATE_ID', '')),
                'offer_accepted' => env('MSG91_SMS_TPL_OFFER_ACCEPTED', env('MSG91_SMS_TEMPLATE_ID', '')),
                'provider_on_the_way' => env('MSG91_SMS_TPL_ON_THE_WAY', env('MSG91_SMS_TEMPLATE_ID', '')),
                'service_started' => env('MSG91_SMS_TPL_SERVICE_STARTED', env('MSG91_SMS_TEMPLATE_ID', '')),
                'service_completed' => env('MSG91_SMS_TPL_SERVICE_COMPLETED', env('MSG91_SMS_TEMPLATE_ID', '')),
                'booking_cancelled' => env('MSG91_SMS_TPL_BOOKING_CANCELLED', env('MSG91_SMS_TEMPLATE_ID', '')),
                'booking_refunded' => env('MSG91_SMS_TPL_BOOKING_REFUNDED', env('MSG91_SMS_TEMPLATE_ID', '')),
                'reminder_24h' => env('MSG91_SMS_TPL_REMINDER_24H', env('MSG91_SMS_TEMPLATE_ID', '')),
                'reminder_1h' => env('MSG91_SMS_TPL_REMINDER_1H', env('MSG91_SMS_TEMPLATE_ID', '')),
            ],
        ],
        'whatsapp' => [
            'integrated_number' => env('MSG91_WHATSAPP_NUMBER', ''),
            'namespace' => env('MSG91_WHATSAPP_NAMESPACE', ''),
            'language' => env('MSG91_WHATSAPP_LANGUAGE', 'en'),
            'default_template' => env('MSG91_WHATSAPP_TEMPLATE', ''),
            'templates' => [
                'booking_offer' => env('MSG91_WA_TPL_BOOKING_OFFER', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'offer_accepted' => env('MSG91_WA_TPL_OFFER_ACCEPTED', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'provider_on_the_way' => env('MSG91_WA_TPL_ON_THE_WAY', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'service_started' => env('MSG91_WA_TPL_SERVICE_STARTED', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'service_completed' => env('MSG91_WA_TPL_SERVICE_COMPLETED', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'booking_cancelled' => env('MSG91_WA_TPL_BOOKING_CANCELLED', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'booking_refunded' => env('MSG91_WA_TPL_BOOKING_REFUNDED', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'reminder_24h' => env('MSG91_WA_TPL_REMINDER_24H', env('MSG91_WHATSAPP_TEMPLATE', '')),
                'reminder_1h' => env('MSG91_WA_TPL_REMINDER_1H', env('MSG91_WHATSAPP_TEMPLATE', '')),
            ],
        ],
        'email' => [
            'from_email' => env('MSG91_EMAIL_FROM', env('MAIL_FROM_ADDRESS', 'no-reply@sakhisevak.com')),
            'from_name' => env('MSG91_EMAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Sakhi Sevak Home Services')),
            'domain' => env('MSG91_EMAIL_DOMAIN', ''),
            'template_id' => env('MSG91_EMAIL_TEMPLATE_ID', ''),
        ],
    ],

];
