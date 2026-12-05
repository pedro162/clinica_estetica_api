<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Integration;

use App\Domain\Integration\Repositories\IntegrationInboxRepositoryInterface;
use App\IntegrationInbox;

class IntegrationInboxRepository implements IntegrationInboxRepositoryInterface
{
    public function create(array $data): IntegrationInbox
    {
        return IntegrationInbox::query()->create($data);
    }

    public function findByEventId(
        string $eventId
    ): ?IntegrationInbox {
        return IntegrationInbox::withTrashed()
            ->useWritePdo()
            ->where('event_id', $eventId)
            ->first();
    }

    public function exists(string $eventId): bool
    {
        return IntegrationInbox::withTrashed()
            ->useWritePdo()
            ->where('event_id', $eventId)
            ->exists();
    }
}
