<?php

declare(strict_types=1);

namespace App\Domain\WorkOrderRequest\Enums;

enum WorkOrderRequestStatus: string
{
    case PENDING = 'PENDING';
    case COMPLETED = 'COMPLETED';
    case REJECTED = 'REJECTED';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::COMPLETED,
            self::REJECTED => true,
            self::PENDING => false,
        };
    }
}
