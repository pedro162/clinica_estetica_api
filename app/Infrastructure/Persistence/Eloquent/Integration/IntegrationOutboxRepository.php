<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Integration;

use App\Domain\Integration\Enums\IntegrationOutboxStatus;
use App\Domain\Integration\Repositories\IntegrationOutboxRepositoryInterface;
use App\IntegrationOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class IntegrationOutboxRepository implements IntegrationOutboxRepositoryInterface
{
    public function create(array $data): IntegrationOutbox
    {
        return IntegrationOutbox::query()->create($data);
    }

    public function findByEventId(
        string $eventId
    ): ?IntegrationOutbox {
        return IntegrationOutbox::withTrashed()
            ->useWritePdo()
            ->where('event_id', $eventId)
            ->first();
    }

    public function findAvailableIds(int $limit): array
    {
        if ($limit < 1 || $limit > 1000) {
            throw new InvalidArgumentException(
                'The batch limit must be between 1 and 1000.'
            );
        }

        return IntegrationOutbox::query()
            ->useWritePdo()
            ->available()
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->map(static fn($id): int => (int) $id)
            ->all();
    }

    public function claim(
        int $id,
        int $lockSeconds
    ): ?IntegrationOutbox {
        if ($lockSeconds < 1) {
            throw new InvalidArgumentException(
                'The lock duration must be greater than zero.'
            );
        }

        return DB::transaction(function () use (
            $id,
            $lockSeconds
        ): ?IntegrationOutbox {
            $event = IntegrationOutbox::query()
                ->useWritePdo()
                ->available()
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if ($event === null) {
                return null;
            }

            $now = now();

            $event->forceFill([
                'status' => IntegrationOutboxStatus::PROCESSING,
                'lock_token' => (string) Str::uuid(),
                'claimed_at' => $now,
                'locked_until' => $now->copy()
                    ->addSeconds($lockSeconds),
                'attempts' => $event->attempts + 1,
            ]);

            $event->saveOrFail();

            return $event;
        }, 3);
    }

    public function markAsPublished(
        int $id,
        string $lockToken
    ): bool {
        $affected = IntegrationOutbox::query()
            ->whereKey($id)
            ->where('lock_token', $lockToken)
            ->where(
                'status',
                IntegrationOutboxStatus::PROCESSING->value
            )
            ->whereNull('published_at')
            ->update([
                'status' => IntegrationOutboxStatus::PUBLISHED->value,
                'published_at' => now(),
                'claimed_at' => null,
                'lock_token' => null,
                'locked_until' => null,
                'next_attempt_at' => null,
                'last_error' => null,
                'updated_at' => now(),
            ]);

        return $affected === 1;
    }

    public function markAsFailed(
        int $id,
        string $lockToken,
        string $error,
        int $delaySeconds
    ): bool {
        if ($delaySeconds < 1) {
            throw new InvalidArgumentException(
                'The retry delay must be greater than zero.'
            );
        }

        $affected = IntegrationOutbox::query()
            ->whereKey($id)
            ->where('lock_token', $lockToken)
            ->where(
                'status',
                IntegrationOutboxStatus::PROCESSING->value
            )
            ->whereNull('published_at')
            ->update([
                'status' => IntegrationOutboxStatus::FAILED->value,
                'last_error' => Str::limit($error, 4000),
                'next_attempt_at' => now()
                    ->addSeconds($delaySeconds),
                'claimed_at' => null,
                'lock_token' => null,
                'locked_until' => null,
                'updated_at' => now(),
            ]);

        return $affected === 1;
    }
}
