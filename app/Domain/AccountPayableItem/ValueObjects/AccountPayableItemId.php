<?php

namespace App\Domain\AccountPayableItem\ValueObjects;

class AccountPayableItemId
{
    private string $value;

    public function __construct(string $value)
    {
        if (!ctype_digit($value)) {
            throw new \InvalidArgumentException('The account payable item id must be a positive integer');
        }

        $this->value = $value;
    }

    public function __toString()
    {
        return $this->value;
    }
}
