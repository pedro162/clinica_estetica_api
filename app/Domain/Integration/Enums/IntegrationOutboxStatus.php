<?php

declare(strict_types=1);

namespace App\Domain\Integration\Enums;

enum IntegrationOutboxStatus: string
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case PUBLISHED = 'PUBLISHED';
    case FAILED = 'FAILED';

    public function isPublished(): bool
    {
        return $this === self::PUBLISHED;
    }

    public function isRetryable(): bool
    {
        return match ($this) {
            self::PENDING,
            self::FAILED => true,
            self::PROCESSING,
            self::PUBLISHED => false,
        };
    }
}
