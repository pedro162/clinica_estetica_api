<?php

namespace Tests\Unit\Domain\PaymentPlan;

use App\Domain\PaymentPlan\ValueObjects\PaymentPlanAverageDays;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanBranchId;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanDescription;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanFirstInstallmentDays;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanGenerateInvoiceManually;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanId;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanInstallmentIntervalDays;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanInstallmentQuantity;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanIsActive;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanIsOpen;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanManualInvoiceSplit;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanMinInstallments;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanName;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanPaymentType;
use App\Domain\PaymentPlan\ValueObjects\PaymentPlanShowAtCounter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio PaymentPlan.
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
            'PaymentPlanAverageDays #1' => [PaymentPlanAverageDays::class, 0, '0'],
            'PaymentPlanAverageDays #2' => [PaymentPlanAverageDays::class, 15, '15'],
            'PaymentPlanBranchId #1' => [PaymentPlanBranchId::class, '0', '0'],
            'PaymentPlanBranchId #2' => [PaymentPlanBranchId::class, '15', '15'],
            'PaymentPlanDescription #1' => [PaymentPlanDescription::class, 'valor', 'valor'],
            'PaymentPlanDescription #2' => [PaymentPlanDescription::class, 'yes', 'yes'],
            'PaymentPlanFirstInstallmentDays #1' => [PaymentPlanFirstInstallmentDays::class, 0, '0'],
            'PaymentPlanFirstInstallmentDays #2' => [PaymentPlanFirstInstallmentDays::class, 15, '15'],
            'PaymentPlanGenerateInvoiceManually #1' => [PaymentPlanGenerateInvoiceManually::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanId #1' => [PaymentPlanId::class, '0', '0'],
            'PaymentPlanId #2' => [PaymentPlanId::class, '15', '15'],
            'PaymentPlanInstallmentIntervalDays #1' => [PaymentPlanInstallmentIntervalDays::class, 0, '0'],
            'PaymentPlanInstallmentIntervalDays #2' => [PaymentPlanInstallmentIntervalDays::class, 15, '15'],
            'PaymentPlanInstallmentQuantity #1' => [PaymentPlanInstallmentQuantity::class, 0, '0'],
            'PaymentPlanInstallmentQuantity #2' => [PaymentPlanInstallmentQuantity::class, 15, '15'],
            'PaymentPlanIsActive #1' => [PaymentPlanIsActive::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanIsOpen #1' => [PaymentPlanIsOpen::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanManualInvoiceSplit #1' => [PaymentPlanManualInvoiceSplit::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanMinInstallments #1' => [PaymentPlanMinInstallments::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanName #1' => [PaymentPlanName::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanPaymentType #1' => [PaymentPlanPaymentType::class, 'Valor de teste', 'Valor de teste'],
            'PaymentPlanShowAtCounter #1' => [PaymentPlanShowAtCounter::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'PaymentPlanAverageDays #1' => [PaymentPlanAverageDays::class, -1],
            'PaymentPlanBranchId #1' => [PaymentPlanBranchId::class, '-1'],
            'PaymentPlanDescription #1' => [PaymentPlanDescription::class, ''],
            'PaymentPlanFirstInstallmentDays #1' => [PaymentPlanFirstInstallmentDays::class, -1],
            'PaymentPlanGenerateInvoiceManually #1' => [PaymentPlanGenerateInvoiceManually::class, ''],
            'PaymentPlanGenerateInvoiceManually #2' => [PaymentPlanGenerateInvoiceManually::class, '   '],
            'PaymentPlanId #1' => [PaymentPlanId::class, '-1'],
            'PaymentPlanInstallmentIntervalDays #1' => [PaymentPlanInstallmentIntervalDays::class, -1],
            'PaymentPlanInstallmentQuantity #1' => [PaymentPlanInstallmentQuantity::class, -1],
            'PaymentPlanIsActive #1' => [PaymentPlanIsActive::class, ''],
            'PaymentPlanIsActive #2' => [PaymentPlanIsActive::class, '   '],
            'PaymentPlanIsOpen #1' => [PaymentPlanIsOpen::class, ''],
            'PaymentPlanIsOpen #2' => [PaymentPlanIsOpen::class, '   '],
            'PaymentPlanManualInvoiceSplit #1' => [PaymentPlanManualInvoiceSplit::class, ''],
            'PaymentPlanManualInvoiceSplit #2' => [PaymentPlanManualInvoiceSplit::class, '   '],
            'PaymentPlanMinInstallments #1' => [PaymentPlanMinInstallments::class, ''],
            'PaymentPlanMinInstallments #2' => [PaymentPlanMinInstallments::class, '   '],
            'PaymentPlanName #1' => [PaymentPlanName::class, ''],
            'PaymentPlanName #2' => [PaymentPlanName::class, '   '],
            'PaymentPlanPaymentType #1' => [PaymentPlanPaymentType::class, ''],
            'PaymentPlanPaymentType #2' => [PaymentPlanPaymentType::class, '   '],
            'PaymentPlanShowAtCounter #1' => [PaymentPlanShowAtCounter::class, ''],
            'PaymentPlanShowAtCounter #2' => [PaymentPlanShowAtCounter::class, '   '],
        ];
    }
}
