<?php

declare(strict_types=1);

namespace App;

use App\Domain\Integration\Enums\IntegrationOutboxStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IntegrationOutbox extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'integration_outboxes';

    protected $fillable = [
        'event_id',
        'exchange',
        'routing_key',
        'payload',
        'status',
        'attempts',
        'published_at',
        'claimed_at',
        'lock_token',
        'locked_until',
        'next_attempt_at',
        'last_error',
    ];

    protected $hidden = [
        'payload',
        'lock_token',
        'last_error',
    ];

    protected $attributes = [
        'status' => IntegrationOutboxStatus::PENDING->value,
        'attempts' => 0,
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => IntegrationOutboxStatus::class,
            'attempts' => 'integer',
            'published_at' => 'datetime',
            'claimed_at' => 'datetime',
            'locked_until' => 'datetime',
            'next_attempt_at' => 'datetime',
        ];
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where(
            'status',
            IntegrationOutboxStatus::PENDING->value
        );
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(
            'status',
            IntegrationOutboxStatus::PUBLISHED->value
        );
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where(
            'status',
            IntegrationOutboxStatus::FAILED->value
        );
    }

    public function scopeAvailable(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereNull('published_at')
            ->where(function (Builder $query) use ($now): void {
                $query
                    ->whereIn('status', [
                        IntegrationOutboxStatus::PENDING->value,
                        IntegrationOutboxStatus::FAILED->value,
                    ])
                    ->orWhere(function (Builder $query) use ($now): void {
                        $query
                            ->where(
                                'status',
                                IntegrationOutboxStatus::PROCESSING->value
                            )
                            ->where(function (Builder $query) use ($now): void {
                                $query
                                    ->whereNull('locked_until')
                                    ->orWhere('locked_until', '<=', $now);
                            });
                    });
            })
            ->where(function (Builder $query) use ($now): void {
                $query
                    ->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query
                    ->whereNull('locked_until')
                    ->orWhere('locked_until', '<=', $now);
            });
    }

    public function isPending(): bool
    {
        return $this->status === IntegrationOutboxStatus::PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->status === IntegrationOutboxStatus::PROCESSING;
    }

    public function isPublished(): bool
    {
        return $this->status === IntegrationOutboxStatus::PUBLISHED;
    }

    public function isFailed(): bool
    {
        return $this->status === IntegrationOutboxStatus::FAILED;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null
            && $this->locked_until->isFuture();
    }
}
