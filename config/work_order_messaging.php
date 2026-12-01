<?php

return [
    'producer' => env('WORK_ORDER_PRODUCER', 'erp_api'),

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

    'prefetch' => (int) env('WORK_ORDER_PREFETCH', 10),
];
