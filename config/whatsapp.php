<?php

/*
 * ============================================================================================
 *  WhatsApp - the ONE place for provider settings and the review template (My AI Reviews).
 * ============================================================================================
 *  After Meta approves a new template: put its id / name / language below (or in .env), then run
 *  php artisan optimize:clear. Nothing else needs to change.
 *
 *  Provider: Meta WhatsApp Cloud API (graph.facebook.com).
 *  Secrets (token, app secret, verify token) belong in .env only, never in this file.
 */

return [

    'meta' => [
        'api_version' => env('WHATSAPP_API_VERSION', 'v23.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        // WHATSAPP_ACCESS_TOKEN (same name as in VB Card India) also works.
        // Permissions: whatsapp_business_messaging + whatsapp_business_management.
        'access_token' => env('WHATSAPP_TOKEN') ?: env('WHATSAPP_ACCESS_TOKEN'),
        'timeout' => 20,
        // Delivery reports and STOP replies: https://myaireviews.in/webhooks/whatsapp
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
    ],

    // Mobiles are stored as 10 digits; this country code is added when sending.
    'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '91'),

    'templates' => [

        // Template "alerts" (English US, id 1906124394035266):
        //   header "Hii {{1}}!"   body "We would love to hear about your experience with us. ..."
        //   button "Share Your Review": DYNAMIC url https://myaireviews.in/w/{{1}}
        'review_request' => [
            'id' => env('WHATSAPP_TEMPLATE_ID', '1906124394035266'),
            'name' => env('WHATSAPP_TEMPLATE_NAME', 'alerts'),
            'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US'),

            // Header variable: 1 for {{1}}, or customer_name for {{customer_name}}.
            'header_variable' => env('WHATSAPP_TEMPLATE_HEADER_VARIABLE', '1'),

            // The app reads the button's address from Meta before sending. If the token is not allowed to read
            // templates, nothing is sent, because clients could land on another website. Set this to true only
            // after you have checked in Meta that the button is https://myaireviews.in/w/{{1}}.
            'button_confirmed' => (bool) env('WHATSAPP_TEMPLATE_BUTTON_CONFIRMED', false),
        ],

    ],

];
