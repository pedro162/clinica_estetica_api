<?php

declare(strict_types=1);

namespace App\Domain\WorkOrderRequest\Repositories;

use App\WorkOrderRequest;

interface WorkOrderRequestRepositoryInterface
{
    public function create(array $data): WorkOrderRequest;

    public function findByRequestId(
        string $requestId,
        string $tenantId
    ): ?WorkOrderRequest;

    public function findByCorrelationId(
        string $correlationId
    ): ?WorkOrderRequest;

    public function findByIdempotencyKey(
        string $idempotencyKey,
        string $tenantId
    ): ?WorkOrderRequest;

    public function findForUpdate(
        string $requestId,
        string $tenantId
    ): ?WorkOrderRequest;

    public function findByCorrelationIdForUpdate(
        string $correlationId
    ): ?WorkOrderRequest;

    public function update(
        WorkOrderRequest $workOrderRequest,
        array $data
    ): WorkOrderRequest;
}
