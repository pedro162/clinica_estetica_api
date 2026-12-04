<?php

declare(strict_types=1);

namespace App\Domain\Integration\Repositories;

use App\IntegrationInbox;

interface IntegrationInboxRepositoryInterface
{
    public function create(array $data): IntegrationInbox;

    public function findByEventId(
        string $eventId
    ): ?IntegrationInbox;

    public function exists(string $eventId): bool;
}
