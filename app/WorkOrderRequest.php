<?php

declare(strict_types=1);

namespace App;

use App\Domain\WorkOrderRequest\Enums\WorkOrderRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrderRequest extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'work_order_requests';

    protected $fillable = [
        'request_id',
        'correlation_id',
        'tenant_id',
        'user_id',
        'idempotency_key',
        'external_code',
        'work_order_id',
        'status',
        'payload',
        'payload_hash',
        'error',
        'completed_at',
        'rejected_at',
        'remote_tenant_id',
    ];

    protected $hidden = [
        'payload',
        'payload_hash',
        'idempotency_key',
    ];

    protected $attributes = [
        'status' => WorkOrderRequestStatus::PENDING->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkOrderRequestStatus::class,
            'payload' => 'array',
            'error' => 'array',
            'completed_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function scopeForTenant(
        Builder $query,
        string $tenantId
    ): Builder {
        return $query->where(
            $this->qualifyColumn('tenant_id'),
            $tenantId
        );
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where(
            'status',
            WorkOrderRequestStatus::PENDING->value
        );
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where(
            'status',
            WorkOrderRequestStatus::COMPLETED->value
        );
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where(
            'status',
            WorkOrderRequestStatus::REJECTED->value
        );
    }

    public function isPending(): bool
    {
        return $this->status === WorkOrderRequestStatus::PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === WorkOrderRequestStatus::COMPLETED;
    }

    public function isRejected(): bool
    {
        return $this->status === WorkOrderRequestStatus::REJECTED;
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }
}
