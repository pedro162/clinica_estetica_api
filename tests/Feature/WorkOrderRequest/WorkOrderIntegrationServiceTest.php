<?php

declare(strict_types=1);

namespace Tests\Feature\WorkOrderRequest;

use App\Application\Commands\WorkOrder\RequestWorkOrderCreationCommand;
use App\Application\Services\WorkOrder\Integration\ProcessWorkOrderResultService;
use App\Application\Services\WorkOrder\Integration\RequestWorkOrderCreationServiceInterface;
use App\Domain\Integration\DTOs\IntegrationEvent;
use App\Domain\Integration\Repositories\IntegrationOutboxRepositoryInterface;
use App\Domain\WorkOrderRequest\Enums\WorkOrderRequestStatus;
use App\Domain\WorkOrderRequest\Exceptions\IdempotencyConflictException;
use App\IntegrationInbox;
use App\IntegrationOutbox;
use App\WorkOrderRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class WorkOrderIntegrationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'work_order_messaging.enabled' => true,
            'work_order_messaging.producer' => 'erp_api',

            'work_order_messaging.tenant_mappings' => [
                '1' => '3',
            ],

            'work_order_messaging.commands.exchange' =>
            'work_order.commands',

            'work_order_messaging.commands.routing_key' =>
            'erp_api.work_order.create_requested.v1',

            'work_order_messaging.results.producer' =>
            'work_order',
        ]);
    }

    public function test_it_creates_request_and_outbox(): void
    {
        $request = $this->createRequest();

        $this->assertTrue($request->isPending());

        $this->assertDatabaseCount(
            'work_order_requests',
            1
        );

        $this->assertDatabaseCount(
            'integration_outboxes',
            1
        );

        $outbox = IntegrationOutbox::query()
            ->firstOrFail();

        $this->assertSame(
            $request->correlation_id,
            $outbox->payload['correlation_id']
        );

        $this->assertSame(
            $request->request_id,
            $outbox->payload['payload']['request_id']
        );

        $this->assertSame(
            'erp_api.work_order.create_requested.v1',
            $outbox->routing_key
        );
    }

    public function test_it_is_idempotent(): void
    {
        $first = $this->createRequest();
        $second = $this->createRequest();

        $this->assertSame(
            $first->request_id,
            $second->request_id
        );

        $this->assertDatabaseCount(
            'work_order_requests',
            1
        );

        $this->assertDatabaseCount(
            'integration_outboxes',
            1
        );
    }

    public function test_it_rejects_conflicting_idempotency_keys(): void
    {
        $this->createRequest();

        $payload = $this->payload();

        $payload['customer']['first_name'] = 'Jane';

        $this->expectException(
            IdempotencyConflictException::class
        );

        $this->createRequest($payload);
    }

    public function test_it_rolls_back_when_outbox_fails(): void
    {
        $this->mock(
            IntegrationOutboxRepositoryInterface::class,
            function (MockInterface $mock): void {
                $mock->shouldReceive('create')
                    ->once()
                    ->andThrow(
                        new RuntimeException('Outbox failure.')
                    );
            }
        );

        try {
            $this->createRequest();

            $this->fail(
                'Expected outbox publication failure.'
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Outbox failure.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount(
            'work_order_requests',
            0
        );

        $this->assertDatabaseCount(
            'integration_outboxes',
            0
        );
    }

    public function test_it_rejects_inconsistent_totals(): void
    {
        $payload = $this->payload();

        $payload['work_order']['total_amount_cents'] = 1;

        $this->expectException(
            ValidationException::class
        );

        try {
            $this->createRequest($payload);
        } finally {
            $this->assertDatabaseCount(
                'work_order_requests',
                0
            );

            $this->assertDatabaseCount(
                'integration_outboxes',
                0
            );
        }
    }

    public function test_it_processes_a_created_event(): void
    {
        $request = $this->createRequest();

        $event = $this->createdEvent($request);

        $result = app(ProcessWorkOrderResultService::class)
            ->execute($event);

        $this->assertTrue($result);

        $request->refresh();

        $this->assertSame(
            WorkOrderRequestStatus::COMPLETED,
            $request->status
        );

        $this->assertSame(
            '100',
            $request->work_order_id
        );

        $this->assertDatabaseCount(
            'integration_inboxes',
            1
        );
    }

    public function test_it_ignores_a_duplicate_event(): void
    {
        $request = $this->createRequest();
        $event = $this->createdEvent($request);

        $service = app(
            ProcessWorkOrderResultService::class
        );

        $this->assertTrue($service->execute($event));
        $this->assertFalse($service->execute($event));

        $this->assertSame(
            1,
            IntegrationInbox::query()->count()
        );
    }

    public function test_it_rejects_an_invalid_remote_tenant(): void
    {
        $request = $this->createRequest();

        $event = $this->createdEvent(
            $request,
            '999'
        );

        try {
            app(ProcessWorkOrderResultService::class)
                ->execute($event);

            $this->fail(
                'Expected remote tenant mismatch.'
            );
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'Remote tenant mismatch.',
                $exception->getMessage()
            );
        }

        $this->assertTrue(
            $request->refresh()->isPending()
        );

        $this->assertDatabaseCount(
            'integration_inboxes',
            0
        );
    }

    public function test_it_processes_a_rejected_event(): void
    {
        $request = $this->createRequest();

        $event = IntegrationEvent::create(
            eventType: 'work_order.creation_rejected',
            producer: 'work_order',
            tenantId: '3',
            correlationId: $request->correlation_id,
            payload: [
                'request_id' => $request->request_id,
                'status' => 'REJECTED',
                'error' => [
                    'code' => 'INVALID_PAYLOAD',
                    'message' => 'Invalid work order.',
                    'retryable' => false,
                ],
            ]
        );

        app(ProcessWorkOrderResultService::class)
            ->execute($event);

        $request->refresh();

        $this->assertTrue($request->isRejected());
        $this->assertNotNull($request->rejected_at);
        $this->assertNull($request->work_order_id);

        $this->assertSame(
            'INVALID_PAYLOAD',
            $request->error['code']
        );
    }

    private function createRequest(
        ?array $payload = null
    ): WorkOrderRequest {
        $command = RequestWorkOrderCreationCommand::build([
            'tenant_id' => '1',
            'user_id' => '1',
            'idempotency_key' => 'test-request-1001',
            'payload' => $payload ?? $this->payload(),
        ]);

        return app(
            RequestWorkOrderCreationServiceInterface::class
        )->execute($command);
    }

    private function createdEvent(
        WorkOrderRequest $request,
        string $tenantId = '3'
    ): IntegrationEvent {
        return IntegrationEvent::create(
            eventType: 'work_order.created',
            producer: 'work_order',
            tenantId: $tenantId,
            correlationId: $request->correlation_id,
            payload: [
                'request_id' => $request->request_id,
                'status' => 'COMPLETED',
                'work_order_id' => '100',
            ]
        );
    }

    private function payload(): array
    {
        return [
            'customer' => [
                'first_name' => 'John',
                'last_name' => 'Silva',
            ],

            'address' => [
                'zip_code' => '01001000',
                'street' => 'Flower Street',
                'city' => 'Sao Paulo',
                'state' => 'SP',
            ],

            'work_order' => [
                'external_code' => 'WO-1001',
                'total_amount_cents' => 30000,

                'items' => [
                    [
                        'service_name' => 'Cleaning service',
                        'quantity' => 2,
                        'unit_amount_cents' => 15000,
                    ],
                ],

                'installments' => [
                    [
                        'payment_method' => 'PIX',
                        'amount_cents' => 30000,
                    ],
                ],
            ],
        ];
    }
}
