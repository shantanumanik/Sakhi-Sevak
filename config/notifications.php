<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Notification Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers: "database", "log", "email", "sms_whatsapp"
    | Multiple active drivers can be specified in enabled_drivers array.
    |
    */

    'default' => env('NOTIFICATION_DRIVER', 'database'),

    'enabled_drivers' => explode(',', env('ENABLED_NOTIFICATION_DRIVERS', 'database,log,email')),

    'channels' => [
        'database' => [
            'driver' => 'database',
        ],

        'log' => [
            'driver' => 'log',
            'channel' => env('NOTIFICATION_LOG_CHANNEL', 'single'),
        ],

        'email' => [
            'driver' => 'email',
            'from_address' => env('MAIL_FROM_ADDRESS', 'no-reply@sakhisevak.com'),
            'from_name' => env('MAIL_FROM_NAME', 'Sakhi Sevak Home Services'),
        ],

        'sms_whatsapp' => [
            'driver' => 'sms_whatsapp',
            'sms_enabled' => env('SMS_ENABLED', false),
            'whatsapp_enabled' => env('WHATSAPP_ENABLED', false),
            'http_endpoint' => env('SMS_HTTP_ENDPOINT', 'https://api.sms-provider.com/v1/send'),
            'http_method' => env('SMS_HTTP_METHOD', 'POST'),
            'api_key' => env('SMS_API_KEY', ''),
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.env('SMS_API_KEY', ''),
            ],
            // Configurable template payload mapping
            'templates' => [
                'booking_offer' => 'New service offer #{booking_number} for {service_name} at {address}. Open your Sakhi Sevak app to accept.',
                'offer_accepted' => 'Technician {provider_name} has accepted your booking #{booking_number}. Scheduled for {scheduled_at}.',
                'provider_on_the_way' => '{provider_name} is on the way for booking #{booking_number}. Your start OTP is: {otp}.',
                'service_started' => 'Service for booking #{booking_number} has started.',
                'service_completed' => 'Booking #{booking_number} is completed. Total: Rs.{amount}. Thank you for choosing Sakhi Sevak.',
                'booking_cancelled' => 'Booking #{booking_number} has been cancelled.',
                'booking_refunded' => 'Refund of Rs.{amount} for booking #{booking_number} has been processed.',
                'reminder_24h' => 'Reminder: Your {service_name} appointment #{booking_number} is scheduled for tomorrow at {scheduled_at}.',
                'reminder_1h' => 'Reminder: Your technician will arrive in 1 hour for booking #{booking_number}.',
            ],
        ],
    ],

];
