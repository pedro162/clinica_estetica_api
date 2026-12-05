<?php

declare(strict_types=1);

return [
    'enabled' => env('WORK_ORDER_MESSAGING_ENABLED', false),

    'producer' => env('WORK_ORDER_PRODUCER', 'erp_api'),

    'connection' => [
        'host' => env('WORK_ORDER_RABBITMQ_HOST', 'rabbitmq'),
        'port' => (int) env('WORK_ORDER_RABBITMQ_PORT', 5672),
        'user' => env('WORK_ORDER_RABBITMQ_USER', 'erp_api'),
        'password' => env('WORK_ORDER_RABBITMQ_PASSWORD'),
        'vhost' => env('WORK_ORDER_RABBITMQ_VHOST', '/'),
        'connection_timeout' => 5.0,
        'read_write_timeout' => 65.0,
        'heartbeat' => 30,
        'keepalive' => true,
    ],

    'commands' => [
        'exchange' => env(
            'WORK_ORDER_COMMAND_EXCHANGE',
            'work_order.commands'
        ),

        'routing_key' => env(
            'WORK_ORDER_COMMAND_ROUTING_KEY',
            'erp_api.work_order.create_requested.v1'
        ),
    ],

    'results' => [
        'producer' => 'work_order',

        'exchange' => env(
            'WORK_ORDER_RESULT_EXCHANGE',
            'domain.events'
        ),

        'queue' => env(
            'WORK_ORDER_RESULT_QUEUE',
            'erp_api.work_order.results'
        ),

        'bindings' => [
            'work_order.work_order.created.v1',
            'work_order.work_order.creation_rejected.v1',
        ],

        'dlx' => env(
            'WORK_ORDER_RESULT_DLX',
            'erp_api.work_order.dead'
        ),

        'dlq' => env(
            'WORK_ORDER_RESULT_DLQ',
            'erp_api.work_order.results.dead'
        ),
    ],

    'outbox' => [
        'batch_size' => (int) env(
            'WORK_ORDER_OUTBOX_BATCH_SIZE',
            100
        ),

        'poll_interval_ms' => (int) env(
            'WORK_ORDER_OUTBOX_POLL_INTERVAL_MS',
            2000
        ),

        'lock_seconds' => (int) env(
            'WORK_ORDER_OUTBOX_LOCK_SECONDS',
            120
        ),

        'max_backoff_seconds' => (int) env(
            'WORK_ORDER_OUTBOX_MAX_BACKOFF_SECONDS',
            3600
        ),

        'confirmation_timeout' => 10.0,
    ],

    'prefetch' => (int) env('WORK_ORDER_PREFETCH', 1),
    'tenant_mappings' => json_decode(
        env('WORK_ORDER_TENANT_MAPPINGS', '{}'),
        true,
        512,
        JSON_THROW_ON_ERROR
    ),
];
