<?php

return [
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],
    // Google sign-in + Google Business Profile (reviews). Create an OAuth "Web application" client in Google Cloud,
    // enable the Business Profile APIs and add GOOGLE_REDIRECT_URI as an authorised redirect URI.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'), // default: APP_URL/auth/google/callback
    ],
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => 'https://api.razorpay.com/v1',
    ],
    // WhatsApp Cloud API (Meta). Only token and phone_number_id must be set in .env; the token needs
    // whatsapp_business_messaging (and whatsapp_business_management, so admin can check the template).
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'template_id' => env('WHATSAPP_TEMPLATE_ID', '1906124394035266'),
        'template_name' => env('WHATSAPP_TEMPLATE_NAME', 'alerts'),
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US'),
        // Variable in the template header "Hii {{1}}!". Use customer_name if the template shows {{customer_name}}.
        'template_header_variable' => env('WHATSAPP_TEMPLATE_HEADER_VARIABLE', '1'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'version' => env('WHATSAPP_API_VERSION', 'v23.0'),
    ],
    'mailgun' => ['domain' => env('MAILGUN_DOMAIN'), 'secret' => env('MAILGUN_SECRET')],
];
