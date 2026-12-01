<?php

namespace App\Infrastructure\Messaging\RabbitMQ;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Wire\AMQPTable;

final class RabbitMQTopology
{
    public function declare(AMQPChannel $channel): void
    {
        $config = config('work_order_messaging');

        $channel->exchange_declare(
            $config['commands']['exchange'],
            'topic',
            false,
            true,
            false
        );

        $channel->exchange_declare(
            $config['results']['exchange'],
            'topic',
            false,
            true,
            false
        );

        $channel->exchange_declare(
            $config['results']['dlx'],
            'direct',
            false,
            true,
            false
        );

        $channel->queue_declare(
            $config['results']['dlq'],
            false,
            true,
            false,
            false
        );

        $channel->queue_bind(
            $config['results']['dlq'],
            $config['results']['dlx'],
            $config['results']['dlq']
        );

        $arguments = new AMQPTable([
            'x-dead-letter-exchange' => $config['results']['dlx'],
            'x-dead-letter-routing-key' => $config['results']['dlq'],
        ]);

        $channel->queue_declare(
            $config['results']['queue'],
            false,
            true,
            false,
            false,
            false,
            $arguments
        );

        foreach ($config['results']['bindings'] as $routingKey) {
            $channel->queue_bind(
                $config['results']['queue'],
                $config['results']['exchange'],
                $routingKey
            );
        }
    }
}
