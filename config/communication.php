<?php

use NextDeveloper\Communication\Services\CrossPlatformNotification\Mattermost;
use NextDeveloper\Communication\Services\Delivery\Twillio;

return [
    'from'  =>  [
        'name'  =>  'PlusClouds LEO',
        'email' =>  'leo@plusclouds.com',
        'reply_to'  =>  'support@plusclouds.com',
        'reply_to_name' =>  'PlusClouds Support'
    ],
    'defaults'  =>  [
        'mailer'    =>  env('COMMUNICATION_DEFAULT_MAILER', 'uzman_posta'),
        'view'      =>  env('COMMUNICATION_DEFAULT_VIEW', 'Communication::emails.generic'),
        'sms'       =>  env('COMMUNICATION_DEFAULT_SMS', Twillio::class),
        'platforms' =>  [
            Mattermost::class,
        ]
    ],
    'labeling'  =>  [
        'logo'      =>  'https://plusclouds.com/assets/frontend/images/logos/plusclouds-logo.png',
        'unsubscribe'    =>  'Don\'t want to receive these emails? <a href="https://plusclouds.com/unsubscribe">Unsubscribe</a>'
    ],
    'scopes'    =>  [
        'global' => [
            //  Dont do this here because it makes infinite loop with user object.
            '\NextDeveloper\IAM\Database\Scopes\AuthorizationScope',
            '\NextDeveloper\Commons\Database\GlobalScopes\LimitScope',
        ]
    ],
    'services'   =>  [
        'uzman_posta'   =>  [
            'api_token'     =>  env('UZMAN_POSTA_API_TOKEN'),
            'api_url'       =>  env('UZMAN_POSTA_API_URL'),
            'class'         =>  \NextDeveloper\Communication\Services\EmailDelivery\UzmanPosta::class,
        ],
        'mailgun'   =>  [
            'api_key'   =>  env('MAILGUN_API_KEY'),
            'api_url'   =>  env('MAILGUN_API_URL'),
            'domain'    =>  env('MAILGUN_DOMAIN'),
            'class'     =>  \NextDeveloper\Communication\Services\EmailDelivery\Mailgun::class,
        ],
        'twilio'    =>  [
            'sid'   =>  env('TWILIO_SID'),
            'token' =>  env('TWILIO_TOKEN'),
            'from'  =>  env('TWILIO_FROM'),
            'class'     =>  \NextDeveloper\Communication\Services\SmsDelivery\Twillio::class,
        ],
        'mattermost'    =>  [
            'webhook_url'   =>  env('MATTERMOST_WEBHOOK_URL'),
            'class'         =>  \NextDeveloper\Communication\Services\CrossPlatformNotification\Mattermost::class,
        ],
        'facebook'  =>  [
            // App-level secret, used to verify X-Hub-Signature-256 on every inbound webhook call.
            'app_secret'    =>  env('FACEBOOK_APP_SECRET'),
            // Arbitrary shared secret we choose; Meta echoes it back during the webhook
            // subscription handshake so we can confirm the callback URL is ours.
            'verify_token'  =>  env('FACEBOOK_WEBHOOK_VERIFY_TOKEN'),
            // Page webhook fields to subscribe on connect. 'messages' (Messenger) needs the pages_messaging permission.
            'subscribed_fields' => env('FACEBOOK_SUBSCRIBED_FIELDS', 'leadgen'),
        ],
        // WhatsApp Business (Cloud API) webhook. One URL for all tenants' numbers.
        'whatsapp'  =>  [
            // Meta App secret that signs the webhook (X-Hub-Signature-256); falls back to the Facebook app secret.
            'app_secret'    =>  env('WHATSAPP_APP_SECRET'),
            // Shared secret we choose; Meta echoes it back during the webhook verification handshake.
            'verify_token'  =>  env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
            // Meta App id and Embedded Signup configuration id (Meta App > WhatsApp > Configuration), used by the signup popup
            'app_id'        =>  env('WHATSAPP_APP_ID'),
            'embedded_signup_config_id' => env('WHATSAPP_EMBEDDED_SIGNUP_CONFIG_ID'),
        ],
    ],

    // Email open pixel and click tracking (leo4#1254). On by default; an account can override with the account meta
    // `email_tracking`, a single message can switch it off with metadata `tracking` = false.
    'tracking' => [
        'enabled'    => env('COMMUNICATION_TRACKING_ENABLED', true),
        // Signed tracking links stop working after this many days
        'token_days' => env('COMMUNICATION_TRACKING_TOKEN_DAYS', 365),
        // Public base URL of the tracking endpoints; defaults to APP_URL
        'base_url'   => env('COMMUNICATION_TRACKING_BASE_URL'),
    ],
];
