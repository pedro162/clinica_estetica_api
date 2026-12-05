<?php

declare(strict_types=1);

namespace App\Application\Commands\WorkOrder;

use InvalidArgumentException;

final class RequestWorkOrderCreationCommand
{
    private function __construct(
        private readonly string $tenantId,
        private readonly string $userId,
        private readonly string $idempotencyKey,
        private readonly array $payload
    ) {
        if (
            trim($tenantId) === ''
            || trim($userId) === ''
        ) {
            throw new InvalidArgumentException(
                'Tenant and user are required.'
            );
        }

        if (
            trim($idempotencyKey) === ''
            || strlen($idempotencyKey) > 100
        ) {
            throw new InvalidArgumentException(
                'Invalid idempotency key.'
            );
        }
    }

    public static function build(array $data): self
    {
        return new self(
            tenantId: (string) ($data['tenant_id'] ?? ''),
            userId: (string) ($data['user_id'] ?? ''),
            idempotencyKey: (string) (
                $data['idempotency_key'] ?? ''
            ),
            payload: $data['payload'] ?? []
        );
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }
}
