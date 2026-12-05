<?php

namespace App\Domain\AccountPayable\ValueObjects;

class AccountPayableStatus
{
    public const ALLOWED = ['aberto', 'pago', 'devolvido'];

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::ALLOWED, true)) {
            throw new \InvalidArgumentException(
                'The account payable status is invalid. It should be one of (' . implode(', ', self::ALLOWED) . ')'
            );
        }

        $this->value = $value;
    }

    public function isOpen(): bool
    {
        return $this->value === 'aberto';
    }

    public function __toString()
    {
        return $this->value;
    }
}
