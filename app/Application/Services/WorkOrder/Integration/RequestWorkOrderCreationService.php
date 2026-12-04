<?php

declare(strict_types=1);

namespace App\Application\Services\WorkOrder\Integration;

use App\Application\Commands\WorkOrder\RequestWorkOrderCreationCommand;
use App\Domain\Integration\DTOs\IntegrationEvent;
use App\Domain\Integration\Enums\IntegrationOutboxStatus;
use App\Domain\Integration\Repositories\IntegrationOutboxRepositoryInterface;
use App\Domain\Integration\ValueObjects\PayloadHash;
use App\Domain\WorkOrderRequest\Enums\WorkOrderRequestStatus;
use App\Domain\WorkOrderRequest\Exceptions\IdempotencyConflictException;
use App\Domain\WorkOrderRequest\Repositories\WorkOrderRequestRepositoryInterface;
use App\WorkOrderRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class RequestWorkOrderCreationService implements
    RequestWorkOrderCreationServiceInterface
{
    public function __construct(
        private readonly WorkOrderRequestRepositoryInterface $repository,
        private readonly IntegrationOutboxRepositoryInterface $outboxRepository,
        private readonly WorkOrderCreationPayloadValidator $validator
    ) {}

    public function execute(
        RequestWorkOrderCreationCommand $command
    ): WorkOrderRequest {
        if (!config('work_order_messaging.enabled')) {
            throw new RuntimeException(
                'Work order integration is currently disabled.',
                503
            );
        }

        $payload = $this->validator->validate(
            $command->getPayload()
        );

        $payloadHash = PayloadHash::generate($payload);

        try {
            return DB::transaction(
                function () use (
                    $command,
                    $payload,
                    $payloadHash
                ): WorkOrderRequest {
                    $existing = $this->repository
                        ->findByIdempotencyKey(
                            $command->getIdempotencyKey(),
                            $command->getTenantId()
                        );

                    if ($existing !== null) {
                        return $this->resolveExistingRequest(
                            $existing,
                            $command,
                            $payloadHash
                        );
                    }

                    return $this->createRequest(
                        $command,
                        $payload,
                        $payloadHash
                    );
                },
                3
            );
        } catch (UniqueConstraintViolationException $exception) {
            // The competing transaction may have created
            // the request using the same idempotency key.

            $existing = $this->repository
                ->findByIdempotencyKey(
                    $command->getIdempotencyKey(),
                    $command->getTenantId()
                );

            if ($existing === null) {
                throw $exception;
            }

            return $this->resolveExistingRequest(
                $existing,
                $command,
                $payloadHash
            );
        }
    }

    private function createRequest(
        RequestWorkOrderCreationCommand $command,
        array $payload,
        string $payloadHash
    ): WorkOrderRequest {
        $requestId = (string) Str::uuid();
        $correlationId = (string) Str::uuid();

        $remoteTenantId = $this->resolveRemoteTenantId(
            $command->getTenantId()
        );

        $request = $this->repository->create([
            'request_id' => $requestId,
            'correlation_id' => $correlationId,
            'tenant_id' => $command->getTenantId(),
            'remote_tenant_id' => $remoteTenantId,
            'user_id' => $command->getUserId(),
            'idempotency_key' => $command->getIdempotencyKey(),
            'payload_hash' => $payloadHash,

            'status' => WorkOrderRequestStatus::PENDING,

            'external_code' =>
            $payload['work_order']['external_code'],

            'payload' => $payload,
        ]);

        $event = IntegrationEvent::create(
            eventType: 'work_order.create_requested',
            producer: (string) config(
                'work_order_messaging.producer'
            ),
            tenantId: $command->getTenantId(),
            correlationId: $correlationId,
            payload: [
                'request_id' => $requestId,
                ...$payload,
            ]
        );

        $routingKey = (string) config(
            'work_order_messaging.commands.routing_key'
        );

        if ($event->routingKey() !== $routingKey) {
            throw new RuntimeException(
                'The configured command routing key is invalid.'
            );
        }

        $this->outboxRepository->create([
            'event_id' => $event->eventId,

            'exchange' => config(
                'work_order_messaging.commands.exchange'
            ),

            'routing_key' => $routingKey,
            'payload' => $event->toArray(),
            'status' => IntegrationOutboxStatus::PENDING,
            'attempts' => 0,
        ]);

        return $request;
    }

    private function resolveExistingRequest(
        WorkOrderRequest $request,
        RequestWorkOrderCreationCommand $command,
        string $payloadHash
    ): WorkOrderRequest {
        if (
            $request->trashed()
            || (string) $request->user_id !== $command->getUserId()
            || !is_string($request->payload_hash)
            || !hash_equals(
                $request->payload_hash,
                $payloadHash
            )
        ) {
            throw new IdempotencyConflictException();
        }

        return $request;
    }

    private function resolveRemoteTenantId(
        string $tenantId
    ): string {
        $mappings = config(
            'work_order_messaging.tenant_mappings',
            []
        );

        $remoteTenantId = $mappings[$tenantId] ?? null;

        if (
            (!is_string($remoteTenantId)
                && !is_int($remoteTenantId))
            || trim((string) $remoteTenantId) === ''
        ) {
            throw ValidationException::withMessages([
                'tenant' => [
                    'The tenant is not configured for Work Order integration.',
                ],
            ]);
        }

        return (string) $remoteTenantId;
    }
}
