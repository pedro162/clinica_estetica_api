<?php

declare(strict_types=1);

namespace App\Domain\Integration\DTOs;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class IntegrationEvent
{
    public function __construct(
        public string $eventId,
        public string $eventType,
        public int $eventVersion,
        public string $occurredAt,
        public string $producer,
        public string $tenantId,
        public string $correlationId,
        public array $payload
    ) {
        if (!Str::isUuid($eventId)) {
            throw new InvalidArgumentException(
                'Invalid event ID.'
            );
        }

        if (!Str::isUuid($correlationId)) {
            throw new InvalidArgumentException(
                'Invalid correlation ID.'
            );
        }

        if ($eventVersion !== 1) {
            throw new InvalidArgumentException(
                'Unsupported event version.'
            );
        }

        if (
            trim($eventType) === ''
            || trim($producer) === ''
            || trim($tenantId) === ''
        ) {
            throw new InvalidArgumentException(
                'Invalid integration event metadata.'
            );
        }

        if (trim($occurredAt) === '') {
            throw new InvalidArgumentException(
                'Invalid event timestamp.'
            );
        }

        CarbonImmutable::parse($occurredAt);
    }

    public static function create(
        string $eventType,
        string $producer,
        string $tenantId,
        string $correlationId,
        array $payload
    ): self {
        return new self(
            eventId: (string) Str::uuid(),
            eventType: $eventType,
            eventVersion: 1,
            occurredAt: now()->utc()->toIso8601String(),
            producer: $producer,
            tenantId: $tenantId,
            correlationId: $correlationId,
            payload: $payload
        );
    }

    public static function fromArray(array $data): self
    {
        $requiredFields = [
            'event_id',
            'event_type',
            'occurred_at',
            'producer',
            'tenant_id',
            'correlation_id',
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($data[$field])
                || !is_string($data[$field])
                || trim($data[$field]) === ''
            ) {
                throw new InvalidArgumentException(
                    "Invalid event field: {$field}."
                );
            }
        }

        if (!is_int($data['event_version'] ?? null)) {
            throw new InvalidArgumentException(
                'Invalid event version.'
            );
        }

        if (!is_array($data['payload'] ?? null)) {
            throw new InvalidArgumentException(
                'Invalid event payload.'
            );
        }

        return new self(
            eventId: $data['event_id'],
            eventType: $data['event_type'],
            eventVersion: $data['event_version'],
            occurredAt: $data['occurred_at'],
            producer: $data['producer'],
            tenantId: $data['tenant_id'],
            correlationId: $data['correlation_id'],
            payload: $data['payload']
        );
    }

    public static function fromJson(string $json): self
    {
        $data = json_decode(
            $json,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($data)) {
            throw new InvalidArgumentException(
                'Invalid integration event.'
            );
        }

        return self::fromArray($data);
    }

    public function routingKey(): string
    {
        return sprintf(
            '%s.%s.v%d',
            $this->producer,
            $this->eventType,
            $this->eventVersion
        );
    }

    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'event_type' => $this->eventType,
            'event_version' => $this->eventVersion,
            'occurred_at' => $this->occurredAt,
            'producer' => $this->producer,
            'tenant_id' => $this->tenantId,
            'correlation_id' => $this->correlationId,
            'payload' => $this->payload,
        ];
    }

    public function toJson(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_THROW_ON_ERROR
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        );
    }
}
