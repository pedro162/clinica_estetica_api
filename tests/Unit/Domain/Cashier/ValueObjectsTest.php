<?php

namespace Tests\Unit\Domain\Cashier;

use App\Domain\Cashier\ValueObjects\CashierAcceptTransfer;
use App\Domain\Cashier\ValueObjects\CashierBalance;
use App\Domain\Cashier\ValueObjects\CashierBalanceType;
use App\Domain\Cashier\ValueObjects\CashierBlockStatus;
use App\Domain\Cashier\ValueObjects\CashierBranchId;
use App\Domain\Cashier\ValueObjects\CashierId;
use App\Domain\Cashier\ValueObjects\CashierMaxValue;
use App\Domain\Cashier\ValueObjects\CashierMinValue;
use App\Domain\Cashier\ValueObjects\CashierName;
use App\Domain\Cashier\ValueObjects\CashierOpenStatus;
use App\Domain\Cashier\ValueObjects\CashierType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Cashier.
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
            'CashierAcceptTransfer #1' => [CashierAcceptTransfer::class, 'yes', 'yes'],
            'CashierAcceptTransfer #2' => [CashierAcceptTransfer::class, 'no', 'no'],
            'CashierAcceptTransfer #3' => [CashierAcceptTransfer::class, '', ''],
            'CashierBalance #1' => [CashierBalance::class, '0', '0'],
            'CashierBalance #2' => [CashierBalance::class, '10.50', '10.50'],
            'CashierBalanceType #1' => [CashierBalanceType::class, 'positivo', 'positivo'],
            'CashierBalanceType #2' => [CashierBalanceType::class, 'negativo', 'negativo'],
            'CashierBalanceType #3' => [CashierBalanceType::class, '', ''],
            'CashierBlockStatus #1' => [CashierBlockStatus::class, 'bloqueado', 'bloqueado'],
            'CashierBlockStatus #2' => [CashierBlockStatus::class, 'liberado', 'liberado'],
            'CashierBlockStatus #3' => [CashierBlockStatus::class, '', ''],
            'CashierBranchId #1' => [CashierBranchId::class, '0', '0'],
            'CashierBranchId #2' => [CashierBranchId::class, '15', '15'],
            'CashierId #1' => [CashierId::class, '0', '0'],
            'CashierId #2' => [CashierId::class, '15', '15'],
            'CashierMaxValue #1' => [CashierMaxValue::class, '0', '0'],
            'CashierMaxValue #2' => [CashierMaxValue::class, '10.50', '10.50'],
            'CashierMinValue #1' => [CashierMinValue::class, '0', '0'],
            'CashierMinValue #2' => [CashierMinValue::class, '10.50', '10.50'],
            'CashierName #1' => [CashierName::class, 'Valor de teste', 'Valor de teste'],
            'CashierOpenStatus #1' => [CashierOpenStatus::class, 'open', 'open'],
            'CashierOpenStatus #2' => [CashierOpenStatus::class, 'close', 'close'],
            'CashierOpenStatus #3' => [CashierOpenStatus::class, '', ''],
            'CashierType #1' => [CashierType::class, 'banco', 'banco'],
            'CashierType #2' => [CashierType::class, 'convencional', 'convencional'],
            'CashierType #3' => [CashierType::class, '', ''],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'CashierAcceptTransfer #1' => [CashierAcceptTransfer::class, 'valor_invalido'],
            'CashierBalance #1' => [CashierBalance::class, '-0.01'],
            'CashierBalanceType #1' => [CashierBalanceType::class, 'valor_invalido'],
            'CashierBlockStatus #1' => [CashierBlockStatus::class, 'valor_invalido'],
            'CashierBranchId #1' => [CashierBranchId::class, '-1'],
            'CashierId #1' => [CashierId::class, '-1'],
            'CashierMaxValue #1' => [CashierMaxValue::class, '-0.01'],
            'CashierMinValue #1' => [CashierMinValue::class, '-0.01'],
            'CashierName #1' => [CashierName::class, ''],
            'CashierName #2' => [CashierName::class, '   '],
            'CashierOpenStatus #1' => [CashierOpenStatus::class, 'valor_invalido'],
            'CashierType #1' => [CashierType::class, 'valor_invalido'],
        ];
    }
}
