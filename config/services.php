<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS, AI Providers and more. This gives a clean
    | location to configure external services throughout the application.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gemini-1.5-flash'),
        'base_url' => env('AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('AI_TIMEOUT', 30),
    ],

    'rag' => [
        'base_url' => env('RAG_SERVICE_URL', 'http://127.0.0.1:8010'),
        'token' => env('RAG_API_TOKEN'),
        'timeout' => (int) env('RAG_SERVICE_TIMEOUT', 30),
    ],

    // Agent IA administrateur (Cloudflare Workers AI) — indépendant de 'ai'.
    'agent_ai' => [
        'provider' => env('AI_AGENT_PROVIDER', 'cloudflare'),
        'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
        'api_token' => env('CLOUDFLARE_API_TOKEN'),
        'model' => env('CLOUDFLARE_AI_MODEL', '@cf/deepseek-ai/deepseek-v4.1-flash-1017'),
        'base_url' => env('CLOUDFLARE_AI_BASE_URL', 'https://api.cloudflare.com/client/v4'),
        'timeout' => (int) env('AGENT_TIMEOUT_SECONDS', 60),
        'max_tool_calls' => (int) env('AGENT_MAX_TOOL_CALLS', 8),
        'reasoning_effort' => env('AGENT_REASONING_EFFORT', 'low'),
    ],

];
