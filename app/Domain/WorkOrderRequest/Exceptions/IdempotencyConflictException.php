<?php

declare(strict_types=1);

namespace App\Domain\WorkOrderRequest\Exceptions;

use RuntimeException;

final class IdempotencyConflictException extends RuntimeException
{
    public function __construct(
        string $message = 'The idempotency key is already in use.'
    ) {
        parent::__construct($message, 409);
    }
}
