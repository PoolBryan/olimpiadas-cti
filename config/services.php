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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'reniec' => [
        'api_key' => env('RENIEC_API_KEY'),
        'url' => env('RENIEC_API_URL', 'http://reniec.devsysve.com/api'),
        'host_ip' => '173.214.163.234',
    ],

    // Consulta de DNI de respaldo: https://decolecta.com (100 consultas gratis al mes)
    'decolecta' => [
        'token' => env('DECOLECTA_TOKEN'),
        'url'   => env('DECOLECTA_URL', 'https://api.decolecta.com'),
    ],

    // Respaldo sin token (apis.net.pe v1). Limita la frecuencia de consultas.
    'apisnet_public' => [
        'enabled' => (bool) env('DNI_PUBLIC_API', true),
        'url'     => env('DNI_PUBLIC_API_URL', 'https://api.apis.net.pe/v1/dni'),
    ],

    // Bot de WhatsApp para notificaciones (opcional; vacío = desactivado)
    'whatsapp' => [
        'url' => env('WHATSAPP_API_URL'),
    ],

];
