<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IntegrationOutbox extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $fillable = [
        'event_id',
        'exchange',
        'routing_key',
        'payload',
        'status',
        'attempts',
        'published_at',
        'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'published_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }
}
