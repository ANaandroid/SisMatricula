<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    // RF-25: asistente del estudiante (Google Gemini).
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        // Modelos en orden de preferencia: si uno agota su cupo (429) o falla, se usa el siguiente.
        'modelos' => array_values(array_filter(array_map('trim', explode(',', (string) env('GEMINI_MODELOS', env('GEMINI_MODEL', 'gemini-3.5-flash-lite,gemini-3.1-flash-lite,gemini-flash-lite-latest,gemini-3.5-flash')))))),
        'timeout' => (int) env('GEMINI_TIMEOUT', 25),
        'limite_diario' => (int) env('ASISTENTE_LIMITE_DIARIO', 10),          // preguntas por estudiante y día
        'limite_global' => (int) env('ASISTENTE_LIMITE_GLOBAL', 60),          // preguntas de todo el instituto por día
        'espera_cupo_minutos' => (int) env('ASISTENTE_ESPERA_CUPO', 30),      // modelo con 429: no se reintenta por N minutos
    ],

];
