<?php

namespace Tests\Unit\Domain\AccountPayable;

use App\Domain\AccountPayable\ValueObjects\AccountPayableAmount;
use App\Domain\AccountPayable\ValueObjects\AccountPayableCategory;
use App\Domain\AccountPayable\ValueObjects\AccountPayableDate;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;
use App\Domain\AccountPayable\ValueObjects\AccountPayableStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio AccountPayable.
 * Cada caso declara a entrada e o valor esperado em __toString().
 */
class ValueObjectsTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testAcceptsValidValues(string $class, mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) new $class($value));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $class, mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new $class($value);
    }

    public static function validValues(): array
    {
        return [
            'AccountPayableAmount #1' => [AccountPayableAmount::class, '150.456', '150.46'],
            'AccountPayableAmount #2' => [AccountPayableAmount::class, '0', '0.00'],
            'AccountPayableAmount #3' => [AccountPayableAmount::class, 10, '10.00'],
            'AccountPayableCategory #1' => [AccountPayableCategory::class, 'aluguel', 'aluguel'],
            'AccountPayableCategory #2' => [AccountPayableCategory::class, 'outros', 'outros'],
            'AccountPayableDate #1' => [AccountPayableDate::class, '2026-12-05', '2026-12-05'],
            'AccountPayableDate #2' => [AccountPayableDate::class, '2026-12-05 10:30:00', '2026-12-05'],
            'AccountPayableId #1' => [AccountPayableId::class, '12', '12'],
            'AccountPayableStatus #1' => [AccountPayableStatus::class, 'aberto', 'aberto'],
            'AccountPayableStatus #2' => [AccountPayableStatus::class, 'pago', 'pago'],
            'AccountPayableStatus #3' => [AccountPayableStatus::class, 'devolvido', 'devolvido'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'AccountPayableAmount #1' => [AccountPayableAmount::class, 'abc'],
            'AccountPayableAmount #2' => [AccountPayableAmount::class, '-0.01'],
            'AccountPayableAmount #3' => [AccountPayableAmount::class, ''],
            'AccountPayableCategory #1' => [AccountPayableCategory::class, 'viagem'],
            'AccountPayableCategory #2' => [AccountPayableCategory::class, ''],
            'AccountPayableCategory #3' => [AccountPayableCategory::class, 'Aluguel'],
            'AccountPayableDate #1' => [AccountPayableDate::class, '05/12/2026'],
            'AccountPayableDate #2' => [AccountPayableDate::class, ''],
            'AccountPayableDate #3' => [AccountPayableDate::class, 'abc'],
            'AccountPayableId #1' => [AccountPayableId::class, '12a'],
            'AccountPayableId #2' => [AccountPayableId::class, '-1'],
            'AccountPayableId #3' => [AccountPayableId::class, ''],
            'AccountPayableStatus #1' => [AccountPayableStatus::class, 'pago_parcial'],
            'AccountPayableStatus #2' => [AccountPayableStatus::class, ''],
            'AccountPayableStatus #3' => [AccountPayableStatus::class, 'ABERTO'],
        ];
    }
}
