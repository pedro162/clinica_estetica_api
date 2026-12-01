<?php

namespace App\Infrastructure\Messaging\RabbitMQ;

use PhpAmqpLib\Message\AMQPMessage;
use RuntimeException;

final class RabbitMQPublisher
{
    public function __construct(
        private readonly RabbitMQConnectionFactory $factory
    ) {}

    public function publish(
        string $exchange,
        string $routingKey,
        array $event
    ): void {
        $connection = $this->factory->create();
        $channel = $connection->channel();

        try {
            $channel->confirm_select();

            $returned = false;

            $channel->set_return_listener(
                function () use (&$returned): void {
                    $returned = true;
                }
            );

            $message = new AMQPMessage(
                json_encode(
                    $event,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                ),
                [
                    'content_type' => 'application/json',
                    'delivery_mode' => 2,
                    'message_id' => $event['event_id'],
                    'correlation_id' => $event['correlation_id'],
                    'type' => $event['event_type'],
                    'timestamp' => time(),
                ]
            );

            $channel->basic_publish(
                $message,
                $exchange,
                $routingKey,
                true
            );

            $channel->wait_for_pending_acks_returns(10.0);

            if ($returned) {
                throw new RuntimeException(
                    'RabbitMQ returned an unroutable message.'
                );
            }
        } finally {
            $channel->close();
            $connection->close();
        }
    }
}
