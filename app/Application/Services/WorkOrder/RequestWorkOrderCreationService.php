<?php

namespace App\Application\Services\WorkOrder;

use App\IntegrationOutbox;
use App\WorkOrderRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RequestWorkOrderCreationService
{
    public function execute(
        array $payload,
        string $tenantId
    ): WorkOrderRequest {
        return DB::transaction(function () use ($payload, $tenantId) {
            $requestId = (string) Str::uuid();
            $correlationId = (string) Str::uuid();
            $eventId = (string) Str::uuid();

            $payload['request_id'] = $requestId;

            $request = WorkOrderRequest::create([
                'request_id' => $requestId,
                'correlation_id' => $correlationId,
                'tenant_id' => $tenantId,
                'status' => 'PENDING',
                'external_code' => $payload['work_order']['external_code'],
                'payload' => $payload,
            ]);

            $event = [
                'event_id' => $eventId,
                'event_type' => 'work_order.create_requested',
                'event_version' => 1,
                'occurred_at' => now()->toIso8601String(),
                'producer' => config('work_order_messaging.producer'),
                'tenant_id' => $tenantId,
                'correlation_id' => $correlationId,
                'payload' => $payload,
            ];

            IntegrationOutbox::create([
                'event_id' => $eventId,
                'exchange' => config(
                    'work_order_messaging.commands.exchange'
                ),
                'routing_key' => config(
                    'work_order_messaging.commands.routing_key'
                ),
                'payload' => $event,
                'status' => 'PENDING',
            ]);

            return $request;
        });
    }
}
