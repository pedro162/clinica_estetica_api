<?php

namespace Tests\Unit\Domain\FinancialMovements;

use App\Domain\FinancialMovements\ValueObjects\FinancialMovementsBranchId;
use App\Domain\FinancialMovements\ValueObjects\FinancialMovementsId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio FinancialMovements.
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
            'FinancialMovementsBranchId #1' => [FinancialMovementsBranchId::class, '0', '0'],
            'FinancialMovementsBranchId #2' => [FinancialMovementsBranchId::class, '15', '15'],
            'FinancialMovementsId #1' => [FinancialMovementsId::class, '0', '0'],
            'FinancialMovementsId #2' => [FinancialMovementsId::class, '15', '15'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'FinancialMovementsBranchId #1' => [FinancialMovementsBranchId::class, '-1'],
            'FinancialMovementsId #1' => [FinancialMovementsId::class, '-1'],
        ];
    }
}
