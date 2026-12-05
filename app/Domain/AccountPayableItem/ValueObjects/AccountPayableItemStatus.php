<?php

namespace App\Domain\AccountPayableItem\ValueObjects;

class AccountPayableItemStatus
{
    public const ALLOWED = ['aberto', 'pago', 'estornado', 'devolvido'];

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::ALLOWED, true)) {
            throw new \InvalidArgumentException(
                'The account payable item status is invalid. It should be one of (' . implode(', ', self::ALLOWED) . ')'
            );
        }

        $this->value = $value;
    }

    public function __toString()
    {
        return $this->value;
    }
}
