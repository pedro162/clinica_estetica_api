<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\WorkOrderRequest;

use App\Domain\WorkOrderRequest\Repositories\WorkOrderRequestRepositoryInterface;
use App\WorkOrderRequest;
use Illuminate\Support\Arr;

class WorkOrderRequestRepository implements WorkOrderRequestRepositoryInterface
{
    public function create(array $data): WorkOrderRequest
    {
        return WorkOrderRequest::query()->create($data);
    }

    public function findByRequestId(
        string $requestId,
        string $tenantId
    ): ?WorkOrderRequest {
        return WorkOrderRequest::query()
            ->useWritePdo()
            ->forTenant($tenantId)
            ->where('request_id', $requestId)
            ->first();
    }

    public function findByCorrelationId(
        string $correlationId
    ): ?WorkOrderRequest {
        return WorkOrderRequest::query()
            ->useWritePdo()
            ->where('correlation_id', $correlationId)
            ->first();
    }

    public function findByIdempotencyKey(
        string $idempotencyKey,
        string $tenantId
    ): ?WorkOrderRequest {
        return WorkOrderRequest::withTrashed()
            ->useWritePdo()
            ->forTenant($tenantId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    public function findForUpdate(
        string $requestId,
        string $tenantId
    ): ?WorkOrderRequest {
        return WorkOrderRequest::query()
            ->useWritePdo()
            ->forTenant($tenantId)
            ->where('request_id', $requestId)
            ->lockForUpdate()
            ->first();
    }

    public function findByCorrelationIdForUpdate(
        string $correlationId
    ): ?WorkOrderRequest {
        return WorkOrderRequest::query()
            ->useWritePdo()
            ->where('correlation_id', $correlationId)
            ->lockForUpdate()
            ->first();
    }

    public function update(
        WorkOrderRequest $workOrderRequest,
        array $data
    ): WorkOrderRequest {
        $attributes = Arr::only($data, [
            'status',
            'work_order_id',
            'error',
            'completed_at',
            'rejected_at',
        ]);

        $workOrderRequest->fill($attributes);

        $workOrderRequest->saveOrFail();

        return $workOrderRequest->refresh();
    }
}
