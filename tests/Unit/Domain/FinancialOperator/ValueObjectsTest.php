<?php

namespace Tests\Unit\Domain\FinancialOperator;

use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorAssumeDuplicata;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorBoletoUpdateLocationType;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorBranchId;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorCurrentRemittanceNumber;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorDiscountPercentage;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorDiscountValue;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorId;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorIsDefault;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorIsReleased;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorOurNumber;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorPersonId;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorProtestDaysQuantity;
use App\Domain\FinancialOperator\ValueObjects\FinancialOperatorTariffValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio FinancialOperator.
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
            'FinancialOperatorAssumeDuplicata #1' => [FinancialOperatorAssumeDuplicata::class, 'valor', 'valor'],
            'FinancialOperatorAssumeDuplicata #2' => [FinancialOperatorAssumeDuplicata::class, 'yes', 'yes'],
            'FinancialOperatorBoletoUpdateLocationType #1' => [FinancialOperatorBoletoUpdateLocationType::class, 'valor', 'valor'],
            'FinancialOperatorBoletoUpdateLocationType #2' => [FinancialOperatorBoletoUpdateLocationType::class, 'yes', 'yes'],
            'FinancialOperatorBranchId #1' => [FinancialOperatorBranchId::class, '0', '0'],
            'FinancialOperatorBranchId #2' => [FinancialOperatorBranchId::class, '15', '15'],
            'FinancialOperatorCurrentRemittanceNumber #1' => [FinancialOperatorCurrentRemittanceNumber::class, '0', '0'],
            'FinancialOperatorCurrentRemittanceNumber #2' => [FinancialOperatorCurrentRemittanceNumber::class, '125', '125'],
            'FinancialOperatorDiscountPercentage #1' => [FinancialOperatorDiscountPercentage::class, 0.0, '0'],
            'FinancialOperatorDiscountPercentage #2' => [FinancialOperatorDiscountPercentage::class, 10.5, '10.5'],
            'FinancialOperatorDiscountValue #1' => [FinancialOperatorDiscountValue::class, 0.0, '0'],
            'FinancialOperatorDiscountValue #2' => [FinancialOperatorDiscountValue::class, 10.5, '10.5'],
            'FinancialOperatorId #1' => [FinancialOperatorId::class, '0', '0'],
            'FinancialOperatorId #2' => [FinancialOperatorId::class, '15', '15'],
            'FinancialOperatorIsDefault #1' => [FinancialOperatorIsDefault::class, 'valor', 'valor'],
            'FinancialOperatorIsDefault #2' => [FinancialOperatorIsDefault::class, 'yes', 'yes'],
            'FinancialOperatorIsReleased #1' => [FinancialOperatorIsReleased::class, 'valor', 'valor'],
            'FinancialOperatorIsReleased #2' => [FinancialOperatorIsReleased::class, 'yes', 'yes'],
            'FinancialOperatorOurNumber #1' => [FinancialOperatorOurNumber::class, '0', '0'],
            'FinancialOperatorOurNumber #2' => [FinancialOperatorOurNumber::class, '000123', '000123'],
            'FinancialOperatorPersonId #1' => [FinancialOperatorPersonId::class, '0', '0'],
            'FinancialOperatorPersonId #2' => [FinancialOperatorPersonId::class, '15', '15'],
            'FinancialOperatorProtestDaysQuantity #1' => [FinancialOperatorProtestDaysQuantity::class, 0, '0'],
            'FinancialOperatorProtestDaysQuantity #2' => [FinancialOperatorProtestDaysQuantity::class, 30, '30'],
            'FinancialOperatorTariffValue #1' => [FinancialOperatorTariffValue::class, 0.0, '0'],
            'FinancialOperatorTariffValue #2' => [FinancialOperatorTariffValue::class, 10.5, '10.5'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'FinancialOperatorAssumeDuplicata #1' => [FinancialOperatorAssumeDuplicata::class, ''],
            'FinancialOperatorBoletoUpdateLocationType #1' => [FinancialOperatorBoletoUpdateLocationType::class, ''],
            'FinancialOperatorBranchId #1' => [FinancialOperatorBranchId::class, '-1'],
            'FinancialOperatorCurrentRemittanceNumber #1' => [FinancialOperatorCurrentRemittanceNumber::class, ''],
            'FinancialOperatorCurrentRemittanceNumber #2' => [FinancialOperatorCurrentRemittanceNumber::class, '   '],
            'FinancialOperatorDiscountPercentage #1' => [FinancialOperatorDiscountPercentage::class, -0.01],
            'FinancialOperatorDiscountValue #1' => [FinancialOperatorDiscountValue::class, -0.01],
            'FinancialOperatorId #1' => [FinancialOperatorId::class, '-1'],
            'FinancialOperatorIsDefault #1' => [FinancialOperatorIsDefault::class, ''],
            'FinancialOperatorIsReleased #1' => [FinancialOperatorIsReleased::class, ''],
            'FinancialOperatorOurNumber #1' => [FinancialOperatorOurNumber::class, ''],
            'FinancialOperatorOurNumber #2' => [FinancialOperatorOurNumber::class, '   '],
            'FinancialOperatorPersonId #1' => [FinancialOperatorPersonId::class, '-1'],
            'FinancialOperatorProtestDaysQuantity #1' => [FinancialOperatorProtestDaysQuantity::class, -1],
            'FinancialOperatorTariffValue #1' => [FinancialOperatorTariffValue::class, -0.01],
        ];
    }
}
