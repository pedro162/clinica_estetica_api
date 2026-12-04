<?php

declare(strict_types=1);

namespace App\Application\Services\WorkOrder\Integration;

use App\Domain\Integration\Contracts\IntegrationEventPublisherInterface;
use App\Domain\Integration\DTOs\IntegrationEvent;
use App\Domain\Integration\Repositories\IntegrationOutboxRepositoryInterface;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class PublishWorkOrderOutboxService
{
    public function __construct(
        private readonly IntegrationOutboxRepositoryInterface $repository,
        private readonly IntegrationEventPublisherInterface $publisher
    ) {}

    public function execute(
        ?int $limit = null,
        ?callable $shouldContinue = null
    ): int {
        if (!config('work_order_messaging.enabled')) {
            return 0;
        }

        $limit ??= (int) config(
            'work_order_messaging.outbox.batch_size',
            100
        );

        $lockSeconds = (int) config(
            'work_order_messaging.outbox.lock_seconds',
            120
        );

        if ($lockSeconds < 1) {
            throw new InvalidArgumentException(
                'Invalid outbox lock duration.'
            );
        }

        $processed = 0;

        foreach (
            $this->repository->findAvailableIds($limit)
            as $id
        ) {
            if (
                $shouldContinue !== null
                && !$shouldContinue()
            ) {
                break;
            }

            $outbox = $this->repository->claim(
                $id,
                $lockSeconds
            );

            if ($outbox === null) {
                continue;
            }

            $processed++;

            $lockToken = (string) $outbox->lock_token;

            try {
                $event = IntegrationEvent::fromArray(
                    $outbox->payload
                );

                if (
                    $event->eventId !== $outbox->event_id
                    || $event->routingKey() !== $outbox->routing_key
                ) {
                    throw new RuntimeException(
                        'Invalid outbox event identity.'
                    );
                }

                $this->publisher->publish(
                    $outbox->exchange,
                    $outbox->routing_key,
                    $event
                );
            } catch (Throwable $exception) {
                $delay = $this->calculateRetryDelay(
                    $outbox->attempts
                );

                $updated = $this->repository->markAsFailed(
                    $outbox->id,
                    $lockToken,
                    $exception::class,
                    $delay
                );

                Log::warning('Integration event publication failed.', [
                    'event_id' => $outbox->event_id,
                    'attempts' => $outbox->attempts,
                    'retry_delay' => $delay,
                    'lock_owned' => $updated,
                    'exception_type' => $exception::class,
                ]);

                continue;
            }

            // Broker confirmed the message.
            // Persist the confirmation outside the publish try/catch.

            $updated = $this->repository->markAsPublished(
                $outbox->id,
                $lockToken
            );

            if (!$updated) {
                Log::warning('Outbox lease lost after publication.', [
                    'event_id' => $outbox->event_id,
                ]);
            }
        }

        return $processed;
    }

    private function calculateRetryDelay(int $attempts): int
    {
        $maxDelay = max(
            1,
            (int) config(
                'work_order_messaging.outbox.max_backoff_seconds',
                3600
            )
        );

        $exponent = min(30, max(1, $attempts));

        $baseDelay = min(
            $maxDelay,
            2 ** $exponent
        );

        $jitter = random_int(
            0,
            max(0, (int) floor($baseDelay * 0.25))
        );

        return min(
            $maxDelay,
            $baseDelay + $jitter
        );
    }
}
