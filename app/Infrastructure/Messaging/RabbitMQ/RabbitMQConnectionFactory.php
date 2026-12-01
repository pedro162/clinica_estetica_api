<?php

namespace App\Infrastructure\Messaging\RabbitMQ;

use PhpAmqpLib\Connection\AMQPStreamConnection;

final class RabbitMQConnectionFactory
{
    public function create(): AMQPStreamConnection
    {
        $config = config('queue.connections.rabbitmq');

        return new AMQPStreamConnection(
            host: $config['host'],
            port: (int) $config['port'],
            user: $config['user'],
            password: $config['password'],
            vhost: $config['vhost'],
            connection_timeout: 5.0,
            read_write_timeout: 60.0,
            heartbeat: 30
        );
    }
}
