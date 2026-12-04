<?php

declare(strict_types=1);

namespace App\Application\Services\WorkOrder\Integration;

use App\Domain\Integration\DTOs\IntegrationEvent;
use App\Domain\Integration\Repositories\IntegrationInboxRepositoryInterface;
use App\Domain\Integration\ValueObjects\PayloadHash;
use App\Domain\WorkOrderRequest\Enums\WorkOrderRequestStatus;
use App\Domain\WorkOrderRequest\Repositories\WorkOrderRequestRepositoryInterface;
use App\IntegrationInbox;
use App\WorkOrderRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class ProcessWorkOrderResultService
{
    private const CREATED = 'work_order.created';

    private const REJECTED = 'work_order.creation_rejected';

    public function __construct(
        private readonly WorkOrderRequestRepositoryInterface $repository,
        private readonly IntegrationInboxRepositoryInterface $inboxRepository
    ) {}

    public function execute(IntegrationEvent $event): bool
    {
        $this->validateEvent($event);

        $hash = PayloadHash::generate(
            $event->toArray()
        );

        try {
            return DB::transaction(
                function () use ($event, $hash): bool {
                    $request = $this->repository
                        ->findByCorrelationIdForUpdate(
                            $event->correlationId
                        );

                    if ($request === null) {
                        throw new RuntimeException(
                            'Work order request not found.'
                        );
                    }

                    $this->validateRequest($request, $event);

                    $existing = $this->inboxRepository
                        ->findByEventId($event->eventId);

                    if ($existing !== null) {
                        $this->validateDuplicate(
                            $existing,
                            $event,
                            $hash
                        );

                        return false;
                    }

                    if ($request->isTerminal()) {
                        $this->validateTerminalResult(
                            $request,
                            $event
                        );
                    } else {
                        $this->applyResult(
                            $request,
                            $event
                        );
                    }

                    $this->inboxRepository->create([
                        'event_id' => $event->eventId,
                        'event_type' => $event->eventType,
                        'correlation_id' => $event->correlationId,
                        'producer' => $event->producer,
                        'tenant_id' => $event->tenantId,
                        'payload_hash' => $hash,
                        'processed_at' => now(),
                    ]);

                    return true;
                },
                3
            );
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->inboxRepository
                ->findByEventId($event->eventId);

            if ($existing === null) {
                throw $exception;
            }

            $this->validateDuplicate(
                $existing,
                $event,
                $hash
            );

            return false;
        }
    }

    private function validateEvent(IntegrationEvent $event): void
    {
        if (
            $event->producer !== config(
                'work_order_messaging.results.producer'
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid event producer.'
            );
        }

        if (!in_array($event->eventType, [
            self::CREATED,
            self::REJECTED,
        ], true)) {
            throw new InvalidArgumentException(
                'Unsupported work order result event.'
            );
        }

        $requestId = $event->payload['request_id'] ?? null;

        if (
            !is_string($requestId)
            || !Str::isUuid($requestId)
        ) {
            throw new InvalidArgumentException(
                'Invalid work order request ID.'
            );
        }

        $expectedStatus = $event->eventType === self::CREATED
            ? WorkOrderRequestStatus::COMPLETED
            : WorkOrderRequestStatus::REJECTED;

        if (
            ($event->payload['status'] ?? null)
            !== $expectedStatus->value
        ) {
            throw new InvalidArgumentException(
                'Inconsistent result status.'
            );
        }

        if ($event->eventType === self::CREATED) {
            $this->getRemoteWorkOrderId($event);

            return;
        }

        $this->getError($event);
    }

    private function validateRequest(
        WorkOrderRequest $request,
        IntegrationEvent $event
    ): void {
        if (
            $request->request_id
            !== $event->payload['request_id']
        ) {
            throw new InvalidArgumentException(
                'Request ID mismatch.'
            );
        }

        if (
            $request->correlation_id
            !== $event->correlationId
        ) {
            throw new InvalidArgumentException(
                'Correlation ID mismatch.'
            );
        }

        if (
            $request->remote_tenant_id === null
            || (string) $request->remote_tenant_id
            !== $event->tenantId
        ) {
            throw new InvalidArgumentException(
                'Remote tenant mismatch.'
            );
        }
    }

    private function validateDuplicate(
        IntegrationInbox $existing,
        IntegrationEvent $event,
        string $hash
    ): void {
        if (
            $existing->correlation_id !== $event->correlationId
            || $existing->producer !== $event->producer
            || !is_string($existing->payload_hash)
            || !hash_equals($existing->payload_hash, $hash)
        ) {
            throw new InvalidArgumentException(
                'Conflicting integration event ID.'
            );
        }
    }

    private function applyResult(
        WorkOrderRequest $request,
        IntegrationEvent $event
    ): void {
        if ($event->eventType === self::CREATED) {
            $this->repository->update($request, [
                'status' => WorkOrderRequestStatus::COMPLETED,
                'work_order_id' => $this->getRemoteWorkOrderId(
                    $event
                ),
                'completed_at' => now(),
                'rejected_at' => null,
                'error' => null,
            ]);

            return;
        }

        $this->repository->update($request, [
            'status' => WorkOrderRequestStatus::REJECTED,
            'work_order_id' => null,
            'completed_at' => null,
            'rejected_at' => now(),
            'error' => $this->getError($event),
        ]);
    }

    private function validateTerminalResult(
        WorkOrderRequest $request,
        IntegrationEvent $event
    ): void {
        if (
            $request->isCompleted()
            && $event->eventType === self::CREATED
            && (string) $request->work_order_id
            === $this->getRemoteWorkOrderId($event)
        ) {
            return;
        }

        if (
            $request->isRejected()
            && $event->eventType === self::REJECTED
            && PayloadHash::generate($request->error ?? [])
            === PayloadHash::generate($this->getError($event))
        ) {
            return;
        }

        throw new InvalidArgumentException(
            'The event conflicts with a terminal request state.'
        );
    }

    private function getRemoteWorkOrderId(
        IntegrationEvent $event
    ): string {
        $id = $event->payload['work_order_id'] ?? null;

        if (
            (!is_string($id) && !is_int($id))
            || trim((string) $id) === ''
            || strlen((string) $id) > 100
        ) {
            throw new InvalidArgumentException(
                'Invalid remote work order ID.'
            );
        }

        return (string) $id;
    }

    private function getError(IntegrationEvent $event): array
    {
        $error = $event->payload['error'] ?? null;

        if (
            !is_array($error)
            || !is_string($error['code'] ?? null)
            || !is_string($error['message'] ?? null)
            || ($error['retryable'] ?? null) !== false
        ) {
            throw new InvalidArgumentException(
                'Invalid definitive rejection payload.'
            );
        }

        return [
            'code' => $error['code'],
            'message' => $error['message'],
            'retryable' => false,
        ];
    }
}
