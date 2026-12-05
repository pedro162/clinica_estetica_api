<?php

namespace App\Domain\AccountPayable\ValueObjects;

use App\ContaPagar;

class AccountPayableCategory
{
    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, ContaPagar::CATEGORIAS, true)) {
            throw new \InvalidArgumentException('The account payable category is invalid');
        }

        $this->value = $value;
    }

    public function __toString()
    {
        return $this->value;
    }
}
