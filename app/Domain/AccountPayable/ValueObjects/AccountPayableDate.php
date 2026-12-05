<?php

namespace App\Domain\AccountPayable\ValueObjects;

/**
 * Data (vencimento, vencimento original) no formato Y-m-d.
 */
class AccountPayableDate
{
    private string $value;

    public function __construct(string $value)
    {
        $date = \DateTime::createFromFormat('Y-m-d', substr(trim($value), 0, 10));

        if (!$date) {
            throw new \InvalidArgumentException('The account payable date is invalid');
        }

        $this->value = $date->format('Y-m-d');
    }

    public function __toString()
    {
        return $this->value;
    }
}
