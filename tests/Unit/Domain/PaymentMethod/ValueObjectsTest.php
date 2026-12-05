<?php

namespace Tests\Unit\Domain\PaymentMethod;

use App\Domain\PaymentMethod\ValueObjects\PaymentMethodBillingCode;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodBranchId;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasCashAdjustment;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasCommission;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasCounterAdjustment;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasCreditLimit;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasDownPayment;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasFinancialOperator;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodHasInstallments;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodName;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodPaymentType;
use App\Domain\PaymentMethod\ValueObjects\PaymentMethodType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio PaymentMethod.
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
            'PaymentMethodBillingCode #1' => [PaymentMethodBillingCode::class, 'valor', 'valor'],
            'PaymentMethodBillingCode #2' => [PaymentMethodBillingCode::class, 'yes', 'yes'],
            'PaymentMethodBranchId #1' => [PaymentMethodBranchId::class, '0', '0'],
            'PaymentMethodBranchId #2' => [PaymentMethodBranchId::class, '15', '15'],
            'PaymentMethodHasCashAdjustment #1' => [PaymentMethodHasCashAdjustment::class, 'valor', 'valor'],
            'PaymentMethodHasCashAdjustment #2' => [PaymentMethodHasCashAdjustment::class, 'yes', 'yes'],
            'PaymentMethodHasCommission #1' => [PaymentMethodHasCommission::class, 'valor', 'valor'],
            'PaymentMethodHasCommission #2' => [PaymentMethodHasCommission::class, 'yes', 'yes'],
            'PaymentMethodHasCounterAdjustment #1' => [PaymentMethodHasCounterAdjustment::class, 'valor', 'valor'],
            'PaymentMethodHasCounterAdjustment #2' => [PaymentMethodHasCounterAdjustment::class, 'yes', 'yes'],
            'PaymentMethodHasCreditLimit #1' => [PaymentMethodHasCreditLimit::class, 'valor', 'valor'],
            'PaymentMethodHasCreditLimit #2' => [PaymentMethodHasCreditLimit::class, 'yes', 'yes'],
            'PaymentMethodHasDownPayment #1' => [PaymentMethodHasDownPayment::class, 'valor', 'valor'],
            'PaymentMethodHasDownPayment #2' => [PaymentMethodHasDownPayment::class, 'yes', 'yes'],
            'PaymentMethodHasFinancialOperator #1' => [PaymentMethodHasFinancialOperator::class, 'valor', 'valor'],
            'PaymentMethodHasFinancialOperator #2' => [PaymentMethodHasFinancialOperator::class, 'yes', 'yes'],
            'PaymentMethodHasInstallments #1' => [PaymentMethodHasInstallments::class, 'valor', 'valor'],
            'PaymentMethodHasInstallments #2' => [PaymentMethodHasInstallments::class, 'yes', 'yes'],
            'PaymentMethodId #1' => [PaymentMethodId::class, '0', '0'],
            'PaymentMethodId #2' => [PaymentMethodId::class, '15', '15'],
            'PaymentMethodName #1' => [PaymentMethodName::class, 'Valor de teste', 'Valor de teste'],
            'PaymentMethodPaymentType #1' => [PaymentMethodPaymentType::class, 'valor', 'valor'],
            'PaymentMethodPaymentType #2' => [PaymentMethodPaymentType::class, 'yes', 'yes'],
            'PaymentMethodType #1' => [PaymentMethodType::class, 'valor', 'valor'],
            'PaymentMethodType #2' => [PaymentMethodType::class, 'yes', 'yes'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'PaymentMethodBillingCode #1' => [PaymentMethodBillingCode::class, ''],
            'PaymentMethodBranchId #1' => [PaymentMethodBranchId::class, '-1'],
            'PaymentMethodHasCashAdjustment #1' => [PaymentMethodHasCashAdjustment::class, ''],
            'PaymentMethodHasCommission #1' => [PaymentMethodHasCommission::class, ''],
            'PaymentMethodHasCounterAdjustment #1' => [PaymentMethodHasCounterAdjustment::class, ''],
            'PaymentMethodHasCreditLimit #1' => [PaymentMethodHasCreditLimit::class, ''],
            'PaymentMethodHasDownPayment #1' => [PaymentMethodHasDownPayment::class, ''],
            'PaymentMethodHasFinancialOperator #1' => [PaymentMethodHasFinancialOperator::class, ''],
            'PaymentMethodHasInstallments #1' => [PaymentMethodHasInstallments::class, ''],
            'PaymentMethodId #1' => [PaymentMethodId::class, '-1'],
            'PaymentMethodName #1' => [PaymentMethodName::class, ''],
            'PaymentMethodName #2' => [PaymentMethodName::class, '   '],
            'PaymentMethodPaymentType #1' => [PaymentMethodPaymentType::class, ''],
            'PaymentMethodType #1' => [PaymentMethodType::class, ''],
        ];
    }
}
