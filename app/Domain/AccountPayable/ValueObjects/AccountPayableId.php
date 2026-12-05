<?php

namespace App\Domain\AccountPayable\ValueObjects;

class AccountPayableId
{
    private string $value;

    public function __construct(string $value)
    {
        if (!ctype_digit($value)) {
            throw new \InvalidArgumentException('The account payable id must be a positive integer');
        }

        $this->value = $value;
    }

    public function __toString()
    {
        return $this->value;
    }
}
