<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IntegrationInbox extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'integration_inboxes';

    protected $fillable = [
        'event_id',
        'event_type',
        'correlation_id',
        'producer',
        'tenant_id',
        'payload_hash',
        'processed_at',
    ];

    protected $hidden = [
        'payload_hash',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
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

    public function scopeForProducer(
        Builder $query,
        string $producer
    ): Builder {
        return $query->where('producer', $producer);
    }

    public function scopeForEvent(
        Builder $query,
        string $eventId
    ): Builder {
        return $query->where('event_id', $eventId);
    }

    public function scopeForCorrelation(
        Builder $query,
        string $correlationId
    ): Builder {
        return $query->where(
            'correlation_id',
            $correlationId
        );
    }
}
