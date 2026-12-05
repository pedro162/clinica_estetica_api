<?php

namespace App\Domain\AccountPayable\ValueObjects;

/**
 * Valor monetário do contas a pagar (bruto, líquido, pago, juros, taxa, desconto, devolvido).
 * Nunca negativo; guardado com duas casas decimais.
 */
class AccountPayableAmount
{
    private float $value;

    public function __construct($value)
    {
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('The account payable amount must be numeric');
        }

        if ((float) $value < 0) {
            throw new \InvalidArgumentException('The account payable amount cannot be negative');
        }

        $this->value = round((float) $value, 2);
    }

    public function value(): float
    {
        return $this->value;
    }

    public function __toString()
    {
        return number_format($this->value, 2, '.', '');
    }
}
