<?php

declare(strict_types=1);

namespace Tests\Feature\Integration;

use App\Domain\Integration\Repositories\IntegrationInboxRepositoryInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IntegrationInboxRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private IntegrationInboxRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = app(
            IntegrationInboxRepositoryInterface::class
        );
    }

    public function test_it_records_a_processed_event(): void
    {
        $data = $this->eventData();

        $event = $this->repository->create($data);

        $this->assertNotNull($event->id);

        $this->assertTrue(
            $this->repository->exists($data['event_id'])
        );

        $this->assertDatabaseHas('integration_inboxes', [
            'event_id' => $data['event_id'],
            'producer' => 'work_order',
        ]);
    }

    public function test_it_finds_a_processed_event(): void
    {
        $data = $this->eventData();

        $created = $this->repository->create($data);

        $found = $this->repository->findByEventId(
            $data['event_id']
        );

        $this->assertNotNull($found);
        $this->assertSame($created->id, $found->id);
    }

    public function test_it_returns_false_for_an_unknown_event(): void
    {
        $this->assertFalse(
            $this->repository->exists(
                (string) Str::uuid()
            )
        );
    }

    public function test_it_prevents_duplicate_events(): void
    {
        $data = $this->eventData();

        $this->repository->create($data);

        $this->expectException(
            UniqueConstraintViolationException::class
        );

        $this->repository->create($data);
    }

    public function test_it_recognizes_soft_deleted_events(): void
    {
        $data = $this->eventData();

        $event = $this->repository->create($data);

        $event->delete();

        $this->assertTrue(
            $this->repository->exists($data['event_id'])
        );

        $found = $this->repository->findByEventId(
            $data['event_id']
        );

        $this->assertNotNull($found);
        $this->assertTrue($found->trashed());
    }

    private function eventData(): array
    {
        return [
            'event_id' => (string) Str::uuid(),
            'correlation_id' => (string) Str::uuid(),
            'event_type' => 'work_order.created',
            'producer' => 'work_order',
            'tenant_id' => '1',
            'payload_hash' => hash('sha256', 'test-event'),
            'processed_at' => now(),
        ];
    }
}
