<?php

declare(strict_types=1);

namespace App\Domain\Integration\Contracts;

use App\Domain\Integration\DTOs\IntegrationEvent;

interface IntegrationEventPublisherInterface
{
    /**
     * Publish a message and wait for broker confirmation.
     *
     * Implementations must throw an exception when
     * publication fails or the message is unroutable.
     */
    public function publish(
        string $exchange,
        string $routingKey,
        IntegrationEvent $event
    ): void;
}
