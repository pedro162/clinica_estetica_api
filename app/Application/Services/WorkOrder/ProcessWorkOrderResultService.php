<?php

namespace App\Application\Services\WorkOrder;

use App\IntegrationInbox;
use App\WorkOrderRequest;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ProcessWorkOrderResultService
{
    public function execute(array $event): void
    {
        DB::transaction(function () use ($event) {
            $eventId = $event['event_id'];
            $type = $event['event_type'];
            $payload = $event['payload'];

            $alreadyProcessed = IntegrationInbox::query()
                ->where('event_id', $eventId)
                ->exists();

            if ($alreadyProcessed) {
                return;
            }

            $request = WorkOrderRequest::query()
                ->where('correlation_id', $event['correlation_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->request_id !== $payload['request_id']) {
                throw new RuntimeException(
                    __('work_order.request_identity_mismatch')
                );
            }

            if ($request->status !== 'PENDING') {
                throw new RuntimeException(
                    __('work_order.conflicting_terminal_result')
                );
            }

            switch ($type) {
                case 'work_order.created':
                    $request->status = 'COMPLETED';
                    $request->work_order_id =
                        (string) $payload['work_order_id'];
                    $request->error = null;
                    break;

                case 'work_order.creation_rejected':
                    $request->status = 'REJECTED';
                    $request->error = $payload['error'];
                    break;

                default:
                    throw new RuntimeException(
                        __('work_order.unsupported_event', ['type' => $type])
                    );
            }

            $request->completed_at = now();
            $request->save();

            IntegrationInbox::create([
                'event_id' => $eventId,
                'event_type' => $type,
                'correlation_id' => $event['correlation_id'],
                'processed_at' => now(),
            ]);
        });
    }
}
