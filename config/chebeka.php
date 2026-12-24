<?php

return [

    /*
    | Your secret key, from the dashboard under Developers → API keys.
    | sk_test_ keys use simulated wallets; sk_live_ keys move real money.
    | Keep it in .env, never in code.
    */
    'secret_key' => env('CHEBEKA_SECRET'),

    /*
    | The Chebeka address, without /v1. Change it only to point at a
    | local or staging copy of Chebeka.
    */
    'base_url' => env('CHEBEKA_BASE_URL', 'https://chebeka.app'),

    /*
    | Retries after a network error, 429 or 5xx, and seconds per request.
    | Every POST keeps the same Idempotency-Key across retries.
    */
    'max_retries' => (int) env('CHEBEKA_MAX_RETRIES', 2),

    'timeout' => (float) env('CHEBEKA_TIMEOUT', 30),

    'webhook' => [

        /*
        | The endpoint's signing secret (whsec_...), shown once when you add
        | the endpoint under Developers → Webhooks.
        */
        'secret' => env('CHEBEKA_WEBHOOK_SECRET'),

        /*
        | Where Chebeka posts events. Give this address, on your domain, when
        | you add the endpoint. Set CHEBEKA_WEBHOOK_PATH=false to turn the
        | route off and handle webhooks yourself.
        */
        'path' => env('CHEBEKA_WEBHOOK_PATH', 'chebeka/webhook'),

        /*
        | Refuse signatures older than this many seconds, so a captured
        | event can't be replayed later.
        */
        'tolerance' => (int) env('CHEBEKA_WEBHOOK_TOLERANCE', 300),

        /*
        | Extra middleware for the webhook route. It never runs the "web"
        | group: no session and no CSRF check, the signature is the check.
        */
        'middleware' => [],

    ],

];
