<?php

declare(strict_types=1);

namespace Tests\Feature\Integration;

use App\Domain\Integration\Enums\IntegrationOutboxStatus;
use App\Domain\Integration\Repositories\IntegrationOutboxRepositoryInterface;
use App\IntegrationOutbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IntegrationOutboxRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private IntegrationOutboxRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = app(
            IntegrationOutboxRepositoryInterface::class
        );
    }

    public function test_it_creates_an_outbox_event(): void
    {
        $event = $this->createEvent();

        $this->assertNotNull($event->id);

        $this->assertSame(
            IntegrationOutboxStatus::PENDING,
            $event->status
        );

        $this->assertSame(0, $event->attempts);

        $this->assertDatabaseHas('integration_outboxes', [
            'event_id' => $event->event_id,
            'status' => IntegrationOutboxStatus::PENDING->value,
        ]);
    }

    public function test_it_claims_an_available_event(): void
    {
        $event = $this->createEvent();

        $claimed = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($claimed);

        $this->assertSame(
            IntegrationOutboxStatus::PROCESSING,
            $claimed->status
        );

        $this->assertNotNull($claimed->lock_token);
        $this->assertNotNull($claimed->claimed_at);
        $this->assertNotNull($claimed->locked_until);
        $this->assertSame(1, $claimed->attempts);
    }

    public function test_it_does_not_claim_a_locked_event(): void
    {
        $event = $this->createEvent();

        $firstClaim = $this->repository->claim(
            $event->id,
            120
        );

        $secondClaim = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($firstClaim);
        $this->assertNull($secondClaim);
    }

    public function test_it_recovers_an_expired_lock(): void
    {
        $event = $this->createEvent();

        $firstClaim = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($firstClaim);

        $this->travel(121)->seconds();

        $secondClaim = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($secondClaim);

        $this->assertNotSame(
            $firstClaim->lock_token,
            $secondClaim->lock_token
        );

        $this->assertSame(2, $secondClaim->attempts);
    }

    public function test_it_marks_an_event_as_published(): void
    {
        $event = $this->createEvent();

        $claimed = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($claimed);

        $result = $this->repository->markAsPublished(
            $claimed->id,
            $claimed->lock_token
        );

        $this->assertTrue($result);

        $event->refresh();

        $this->assertSame(
            IntegrationOutboxStatus::PUBLISHED,
            $event->status
        );

        $this->assertNotNull($event->published_at);
        $this->assertNull($event->lock_token);
        $this->assertNull($event->locked_until);
    }

    public function test_it_rejects_an_invalid_lock_token(): void
    {
        $event = $this->createEvent();

        $this->repository->claim($event->id, 120);

        $result = $this->repository->markAsPublished(
            $event->id,
            (string) Str::uuid()
        );

        $this->assertFalse($result);

        $this->assertSame(
            IntegrationOutboxStatus::PROCESSING,
            $event->refresh()->status
        );
    }

    public function test_an_old_publisher_cannot_update_a_reclaimed_event(): void
    {
        $event = $this->createEvent();

        $firstClaim = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($firstClaim);

        $this->travel(121)->seconds();

        $secondClaim = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($secondClaim);

        $this->assertFalse(
            $this->repository->markAsPublished(
                $event->id,
                $firstClaim->lock_token
            )
        );

        $this->assertTrue(
            $this->repository->markAsPublished(
                $event->id,
                $secondClaim->lock_token
            )
        );
    }

    public function test_it_schedules_a_retry_after_failure(): void
    {
        $event = $this->createEvent();

        $claimed = $this->repository->claim(
            $event->id,
            120
        );

        $this->assertNotNull($claimed);

        $result = $this->repository->markAsFailed(
            $event->id,
            $claimed->lock_token,
            'RabbitMQ connection timeout.',
            60
        );

        $this->assertTrue($result);

        $event->refresh();

        $this->assertSame(
            IntegrationOutboxStatus::FAILED,
            $event->status
        );

        $this->assertNotNull($event->next_attempt_at);
        $this->assertNotNull($event->last_error);
        $this->assertNull($event->lock_token);

        $this->assertNotContains(
            $event->id,
            $this->repository->findAvailableIds(100)
        );

        $this->travel(61)->seconds();

        $this->assertContains(
            $event->id,
            $this->repository->findAvailableIds(100)
        );
    }

    #[DataProvider('availabilityProvider')]
    public function test_it_identifies_available_events(
        string $status,
        ?int $lockOffset,
        ?int $retryOffset,
        bool $published,
        bool $expected
    ): void {
        $event = $this->createEvent([
            'status' => $status,
            'locked_until' => $lockOffset === null
                ? null
                : now()->addSeconds($lockOffset),
            'next_attempt_at' => $retryOffset === null
                ? null
                : now()->addSeconds($retryOffset),
            'published_at' => $published ? now() : null,
        ]);

        $availableIds = $this->repository
            ->findAvailableIds(100);

        $this->assertSame(
            $expected,
            in_array($event->id, $availableIds, true)
        );
    }

    public static function availabilityProvider(): array
    {
        return [
            'pending event' => [
                'PENDING',
                null,
                null,
                false,
                true,
            ],

            'processing with active lock' => [
                'PROCESSING',
                120,
                null,
                false,
                false,
            ],

            'processing with expired lock' => [
                'PROCESSING',
                -120,
                null,
                false,
                true,
            ],

            'failed waiting for retry' => [
                'FAILED',
                null,
                120,
                false,
                false,
            ],

            'failed ready for retry' => [
                'FAILED',
                null,
                -120,
                false,
                true,
            ],

            'published event' => [
                'PUBLISHED',
                null,
                null,
                true,
                false,
            ],
        ];
    }

    private function createEvent(
        array $attributes = []
    ): IntegrationOutbox {
        $eventId = (string) Str::uuid();

        return $this->repository->create(array_merge([
            'event_id' => $eventId,
            'exchange' => 'work_order.commands',
            'routing_key' =>
            'erp_api.work_order.create_requested.v1',
            'payload' => [
                'event_id' => $eventId,
                'event_type' => 'work_order.create_requested',
                'event_version' => 1,
                'producer' => 'erp_api',
                'tenant_id' => '1',
                'correlation_id' => (string) Str::uuid(),
                'occurred_at' => now()->toIso8601String(),
                'payload' => [
                    'request_id' => (string) Str::uuid(),
                ],
            ],
            'status' => IntegrationOutboxStatus::PENDING,
            'attempts' => 0,
        ], $attributes));
    }
}
