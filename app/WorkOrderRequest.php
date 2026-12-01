<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class WorkOrderRequest extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $fillable = [
        'request_id',
        'correlation_id',
        'tenant_id',
        'status',
        'external_code',
        'work_order_id',
        'payload',
        'error',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'error' => 'array',
            'completed_at' => 'datetime',
        ];
    }
}
