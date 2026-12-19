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
        'model' => env('AI_MODEL', 'gemini-3.5-flash'),
        'base_url' => env('AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('AI_TIMEOUT', 30),
    ],

    'rag' => [
        'auto_index' => env('RAG_AUTO_INDEX', true),
        'base_url' => env('RAG_SERVICE_URL', 'http://127.0.0.1:8010'),
        'token' => env('RAG_API_TOKEN'),
        'timeout' => (int) env('RAG_SERVICE_TIMEOUT', 30),
    ],

    // Agent IA administrateur (Cloudflare Workers AI) — indépendant de 'ai'.
    'agent_ai' => [
        'provider' => env('AI_AGENT_PROVIDER', 'cloudflare'),
        'account_id' => env('CF_ACCOUNT_ID', env('CLOUDFLARE_ACCOUNT_ID')),
        'api_token' => env('CF_API_TOKEN', env('CLOUDFLARE_API_TOKEN')),
        'model' => env('CLOUDFLARE_AI_MODEL', '@cf/meta/llama-3.3-70b-instruct-fp8-fast'),
        'fallback_model' => env('CLOUDFLARE_AI_FALLBACK_MODEL', '@cf/meta/llama-3.1-8b-instruct'),
        'recommended_models' => [
            '@cf/meta/llama-3.3-70b-instruct-fp8-fast',
            '@cf/meta/llama-3.1-8b-instruct',
            '@cf/deepseek-ai/deepseek-r1-distill-qwen-32b',
            '@hf/thebloke/deepseek-coder-6.7b-instruct-awq',
            '@cf/meta/llama-3.2-3b-instruct',
        ],
        'base_url' => env('CLOUDFLARE_AI_BASE_URL', 'https://api.cloudflare.com/client/v4'),
        'timeout' => (int) env('AGENT_TIMEOUT_SECONDS', 60),
        'max_tool_calls' => (int) env('AGENT_MAX_TOOL_CALLS', 8),
        'reasoning_effort' => env('AGENT_REASONING_EFFORT', 'low'),
        'daily_quota_requests' => (int) env('CLOUDFLARE_AI_DAILY_REQUESTS', 100),
        'daily_quota_tokens' => (int) env('CLOUDFLARE_AI_DAILY_TOKENS', 250000),
    ],

    // Supabase — préparation backend. La clé secrète reste serveur uniquement ;
    // le frontend Vite utilise sa propre clé publishable (VITE_SUPABASE_PUBLISHABLE_KEY).
    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'publishable_key' => env('SUPABASE_PUBLISHABLE_KEY'),
        'secret_key' => env('SUPABASE_SECRET_KEY'),
        'jwks_url' => env('SUPABASE_JWKS_URL'),
        'bucket' => env('SUPABASE_STORAGE_BUCKET', 'cours-pdf'),
        // Mot de passe Postgres (pooler) — uniquement pour une future migration
        // de la base ; à remplir par l'administrateur dans .env, jamais commité.
        'db_password' => env('SUPABASE_DB_PASSWORD'),
    ],

    // Connexion Google (OAuth 2.0) — identifiants dans .env (jamais versionnés).
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
    ],

];
