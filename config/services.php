<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | Este archivo es para almacenar las credenciales de servicios de terceros como
    | Mailgun, Postmark, AWS, etc. También agregamos aquí la configuración de
    | WhatsApp Cloud API para Optichat CRM.
    |
    */

    'mailgun' => [
        'domain'   => env('MAILGUN_DOMAIN'),
        'secret'   => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme'   => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel'              => env('SLACK_NOTIFICATIONS_CHANNEL'),
        ],
    ],

    // Ejemplo de OAuth (si algún día lo usas)
    'github' => [
        'client_id'     => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect'      => env('GITHUB_REDIRECT_URL'),
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Cloud API (Optichat CRM)
    |--------------------------------------------------------------------------
    |
    | Configuración centralizada para la verificación del webhook y valores
    | por defecto. Para enviar mensajes usamos los datos por óptica
    | (phone_number_id y token) guardados en la base de datos.
    |
    */

    'whatsapp' => [

        // Token que Meta usará para validar el webhook (GET ?hub_verify_token=...)
        // Debe coincidir con WA_VERIFY_TOKEN en tu .env
        'verify_token' => env('WA_VERIFY_TOKEN', 'optichat-dev-token'),

        // (Opcional) Valores por defecto si algún día quieres un número global
        // En tu caso, ya los guardas por óptica en la tabla `opticas`.
        'default_phone_number_id' => env('WA_PHONE_NUMBER_ID'),
        'default_access_token'    => env('WA_ACCESS_TOKEN'),

        // Versión base de la API de Meta
        'base_uri' => env('WA_BASE_URI', 'https://graph.facebook.com/v21.0'),
    ],

];
