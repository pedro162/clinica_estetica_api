<?php

declare(strict_types=1);

namespace App\Domain\Integration\Repositories;

use App\IntegrationOutbox;

interface IntegrationOutboxRepositoryInterface
{
    public function create(array $data): IntegrationOutbox;

    public function findByEventId(
        string $eventId
    ): ?IntegrationOutbox;

    public function findAvailableIds(int $limit): array;

    public function claim(
        int $id,
        int $lockSeconds
    ): ?IntegrationOutbox;

    public function markAsPublished(
        int $id,
        string $lockToken
    ): bool;

    public function markAsFailed(
        int $id,
        string $lockToken,
        string $error,
        int $delaySeconds
    ): bool;
}
