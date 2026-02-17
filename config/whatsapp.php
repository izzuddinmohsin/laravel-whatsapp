<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default WhatsApp Driver
    |--------------------------------------------------------------------------
    |
    | Currently supported: "evolution"
    | Future support: "meta" (WhatsApp Cloud API)
    |
    */
    'driver' => env('WHATSAPP_DRIVER', 'evolution'),

    /*
    |--------------------------------------------------------------------------
    | Driver Configurations
    |--------------------------------------------------------------------------
    */
    'drivers' => [

        'evolution' => [
            'base_url' => env('EVOLUTION_API_URL', 'http://localhost:8080'),
            'api_key' => env('EVOLUTION_API_KEY', ''),
            'instance' => env('EVOLUTION_INSTANCE', 'default'),
            'timeout' => env('EVOLUTION_API_TIMEOUT', 30),
            'retry_times' => env('EVOLUTION_API_RETRY', 3),
            'retry_sleep' => env('EVOLUTION_API_RETRY_SLEEP', 100),
        ],

        // Future: Meta WhatsApp Cloud API
        // 'meta' => [
        //     'token' => env('META_WHATSAPP_TOKEN', ''),
        //     'phone_number_id' => env('META_PHONE_NUMBER_ID', ''),
        //     'business_id' => env('META_BUSINESS_ID', ''),
        //     'api_version' => env('META_API_VERSION', 'v21.0'),
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    */
    'webhook' => [
        'url' => env('WHATSAPP_WEBHOOK_URL', null),
        'path' => env('WHATSAPP_WEBHOOK_PATH', '/whatsapp/webhook'),
        'secret' => env('WHATSAPP_WEBHOOK_SECRET', null),
        'base64' => env('WHATSAPP_WEBHOOK_BASE64', true),
        'middleware' => ['api'],
        'events' => [
            'QRCODE_UPDATED',
            'CONNECTION_UPDATE',
            'MESSAGES_UPSERT',
            'MESSAGES_UPDATE',
            'SEND_MESSAGE',
            'PRESENCE_UPDATE',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Instance Defaults
    |--------------------------------------------------------------------------
    |
    | Default settings when creating a new WhatsApp instance.
    |
    */
    'instance' => [
        'integration' => env('WHATSAPP_INTEGRATION', 'WHATSAPP-BAILEYS'),
        'reject_call' => env('WHATSAPP_REJECT_CALL', false),
        'msg_call' => env('WHATSAPP_MSG_CALL', ''),
        'groups_ignore' => env('WHATSAPP_GROUPS_IGNORE', false),
        'always_online' => env('WHATSAPP_ALWAYS_ONLINE', false),
        'read_messages' => env('WHATSAPP_READ_MESSAGES', false),
        'read_status' => env('WHATSAPP_READ_STATUS', false),
        'sync_full_history' => env('WHATSAPP_SYNC_FULL_HISTORY', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Instance
    |--------------------------------------------------------------------------
    |
    | The default instance ID to use when none is specified.
    |
    */
    'default_instance' => env('WHATSAPP_DEFAULT_INSTANCE', null),

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    |
    | Enable queue support for sending messages and processing webhooks
    | asynchronously.
    |
    */
    'queue' => [
        'enabled' => env('WHATSAPP_QUEUE_ENABLED', false),
        'connection' => env('WHATSAPP_QUEUE_CONNECTION', null),
        'queue' => env('WHATSAPP_QUEUE_NAME', 'whatsapp'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Control whether to persist webhook and message data to the database.
    | Disable for lightweight usage without database migrations.
    |
    */
    'storage' => [
        'webhooks' => env('WHATSAPP_STORE_WEBHOOKS', true),
        'messages' => env('WHATSAPP_STORE_MESSAGES', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cleanup Configuration
    |--------------------------------------------------------------------------
    |
    | Configure retention periods for automatic cleanup of old data.
    | Run: php artisan whatsapp:cleanup
    |
    */
    'cleanup' => [
        'webhooks_days' => env('WHATSAPP_CLEANUP_WEBHOOKS_DAYS', 30),
        'messages_days' => env('WHATSAPP_CLEANUP_MESSAGES_DAYS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Media Configuration
    |--------------------------------------------------------------------------
    */
    'media' => [
        'disk' => env('WHATSAPP_MEDIA_DISK', 'public'),
        'directory' => env('WHATSAPP_MEDIA_DIRECTORY', 'whatsapp-media'),
        'max_size' => env('WHATSAPP_MEDIA_MAX_SIZE', 16 * 1024), // 16MB in KB
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('WHATSAPP_CACHE_ENABLED', true),
        'ttl' => env('WHATSAPP_CACHE_TTL', 60),
        'prefix' => 'whatsapp_',
    ],

];
