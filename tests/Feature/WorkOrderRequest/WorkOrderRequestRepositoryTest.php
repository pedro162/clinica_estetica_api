<?php

declare(strict_types=1);

namespace Tests\Feature\WorkOrderRequest;

use App\Domain\WorkOrderRequest\Enums\WorkOrderRequestStatus;
use App\Domain\WorkOrderRequest\Repositories\WorkOrderRequestRepositoryInterface;
use App\WorkOrderRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkOrderRequestRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private WorkOrderRequestRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = app(
            WorkOrderRequestRepositoryInterface::class
        );
    }

    public function test_it_creates_a_work_order_request(): void
    {
        $request = $this->createRequest();

        $this->assertNotNull($request->id);

        $this->assertSame(
            WorkOrderRequestStatus::PENDING,
            $request->status
        );

        $this->assertTrue($request->isPending());
    }

    public function test_it_finds_a_request_by_id(): void
    {
        $request = $this->createRequest();

        $found = $this->repository->findByRequestId(
            $request->request_id,
            $request->tenant_id
        );

        $this->assertNotNull($found);

        $this->assertSame(
            $request->id,
            $found->id
        );
    }

    public function test_it_prevents_cross_tenant_access(): void
    {
        $request = $this->createRequest([
            'tenant_id' => '1',
        ]);

        $found = $this->repository->findByRequestId(
            $request->request_id,
            '2'
        );

        $this->assertNull($found);
    }

    public function test_it_finds_a_request_by_correlation_id(): void
    {
        $request = $this->createRequest();

        $found = $this->repository->findByCorrelationId(
            $request->correlation_id
        );

        $this->assertNotNull($found);
        $this->assertSame($request->id, $found->id);
    }

    public function test_it_finds_a_request_by_idempotency_key(): void
    {
        $request = $this->createRequest();

        $found = $this->repository->findByIdempotencyKey(
            $request->idempotency_key,
            $request->tenant_id
        );

        $this->assertNotNull($found);
        $this->assertSame($request->id, $found->id);
    }

    public function test_it_prevents_duplicate_idempotency_keys(): void
    {
        $key = (string) Str::uuid();

        $this->createRequest([
            'tenant_id' => '1',
            'idempotency_key' => $key,
        ]);

        $this->expectException(
            UniqueConstraintViolationException::class
        );

        $this->createRequest([
            'tenant_id' => '1',
            'idempotency_key' => $key,
        ]);
    }

    public function test_different_tenants_can_use_the_same_key(): void
    {
        $key = (string) Str::uuid();

        $first = $this->createRequest([
            'tenant_id' => '1',
            'idempotency_key' => $key,
        ]);

        $second = $this->createRequest([
            'tenant_id' => '2',
            'idempotency_key' => $key,
        ]);

        $this->assertNotSame(
            $first->id,
            $second->id
        );
    }

    public function test_it_updates_a_request_to_completed(): void
    {
        $request = $this->createRequest();

        $updated = DB::transaction(
            function () use ($request): WorkOrderRequest {
                $locked = $this->repository->findForUpdate(
                    $request->request_id,
                    $request->tenant_id
                );

                $this->assertNotNull($locked);

                return $this->repository->update(
                    $locked,
                    [
                        'status' => WorkOrderRequestStatus::COMPLETED,
                        'work_order_id' => '100',
                        'completed_at' => now(),
                    ]
                );
            }
        );

        $this->assertTrue($updated->isCompleted());
        $this->assertSame('100', $updated->work_order_id);
        $this->assertNotNull($updated->completed_at);
    }

    public function test_it_does_not_update_immutable_fields(): void
    {
        $request = $this->createRequest();

        $originalRequestId = $request->request_id;
        $originalCorrelationId = $request->correlation_id;

        $updated = $this->repository->update(
            $request,
            [
                'tenant_id' => '999',
                'request_id' => (string) Str::uuid(),
                'correlation_id' => (string) Str::uuid(),
                'status' => WorkOrderRequestStatus::REJECTED,
                'error' => [
                    'code' => 'INVALID_PAYLOAD',
                    'message' => 'Invalid work order data.',
                ],
                'rejected_at' => now(),
            ]
        );

        $this->assertSame(
            '1',
            $updated->tenant_id
        );

        $this->assertSame(
            $originalRequestId,
            $updated->request_id
        );

        $this->assertSame(
            $originalCorrelationId,
            $updated->correlation_id
        );

        $this->assertTrue($updated->isRejected());
    }

    public function test_it_recognizes_soft_deleted_idempotency_keys(): void
    {
        $request = $this->createRequest();

        $request->delete();

        $found = $this->repository->findByIdempotencyKey(
            $request->idempotency_key,
            $request->tenant_id
        );

        $this->assertNotNull($found);
        $this->assertTrue($found->trashed());
    }

    private function createRequest(
        array $attributes = []
    ): WorkOrderRequest {
        $payload = [
            'customer' => [
                'first_name' => 'John',
            ],
            'work_order' => [
                'external_code' => 'WO-100',
                'total_amount_cents' => 10000,
            ],
        ];

        return $this->repository->create(array_merge([
            'request_id' => (string) Str::uuid(),
            'correlation_id' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'tenant_id' => '1',
            'user_id' => '1',
            'status' => WorkOrderRequestStatus::PENDING,
            'external_code' => 'WO-100',
            'payload' => $payload,
            'payload_hash' => hash(
                'sha256',
                json_encode($payload, JSON_THROW_ON_ERROR)
            ),
        ], $attributes));
    }
}
