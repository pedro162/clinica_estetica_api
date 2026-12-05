<?php

namespace Tests\Unit\Domain\AccountReceivable;

use App\Domain\AccountReceivable\ValueObjects\AccountReceivableBranchId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableClearanceDate;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableClearancePersonId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableClearanceType;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableDescription;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableDiscountValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableDocument;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableDueDate;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableFeeValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableFinancialOperatorId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableGrossValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableInterestValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableIsImportedData;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableNetValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableOriginalDueDate;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivablePaidValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivablePaymentDate;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivablePaymentMethodId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivablePaymentPlanId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivablePersonId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableReceivableAccountId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableResponsibleId;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableReturnedValue;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableStatus;
use App\Domain\AccountReceivable\ValueObjects\AccountReceivableTenantId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio AccountReceivable.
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
            'AccountReceivableBranchId #1' => [AccountReceivableBranchId::class, '0', '0'],
            'AccountReceivableBranchId #2' => [AccountReceivableBranchId::class, '15', '15'],
            'AccountReceivableClearanceDate #1' => [AccountReceivableClearanceDate::class, 'valor', 'valor'],
            'AccountReceivableClearanceDate #2' => [AccountReceivableClearanceDate::class, 'yes', 'yes'],
            'AccountReceivableClearancePersonId #1' => [AccountReceivableClearancePersonId::class, '0', '0'],
            'AccountReceivableClearancePersonId #2' => [AccountReceivableClearancePersonId::class, '15', '15'],
            'AccountReceivableClearanceType #1' => [AccountReceivableClearanceType::class, 'valor', 'valor'],
            'AccountReceivableClearanceType #2' => [AccountReceivableClearanceType::class, 'yes', 'yes'],
            'AccountReceivableDescription #1' => [AccountReceivableDescription::class, 'valor', 'valor'],
            'AccountReceivableDescription #2' => [AccountReceivableDescription::class, 'yes', 'yes'],
            'AccountReceivableDiscountValue #1' => [AccountReceivableDiscountValue::class, '0', '0'],
            'AccountReceivableDiscountValue #2' => [AccountReceivableDiscountValue::class, '10.50', '10.50'],
            'AccountReceivableDocument #1' => [AccountReceivableDocument::class, 'valor', 'valor'],
            'AccountReceivableDocument #2' => [AccountReceivableDocument::class, 'yes', 'yes'],
            'AccountReceivableDueDate #1' => [AccountReceivableDueDate::class, 'valor', 'valor'],
            'AccountReceivableDueDate #2' => [AccountReceivableDueDate::class, 'yes', 'yes'],
            'AccountReceivableFeeValue #1' => [AccountReceivableFeeValue::class, '0', '0'],
            'AccountReceivableFeeValue #2' => [AccountReceivableFeeValue::class, '10.50', '10.50'],
            'AccountReceivableFinancialOperatorId #1' => [AccountReceivableFinancialOperatorId::class, '0', '0'],
            'AccountReceivableFinancialOperatorId #2' => [AccountReceivableFinancialOperatorId::class, '15', '15'],
            'AccountReceivableGrossValue #1' => [AccountReceivableGrossValue::class, 'valor', 'valor'],
            'AccountReceivableGrossValue #2' => [AccountReceivableGrossValue::class, 'yes', 'yes'],
            'AccountReceivableId #1' => [AccountReceivableId::class, '0', '0'],
            'AccountReceivableId #2' => [AccountReceivableId::class, '15', '15'],
            'AccountReceivableInterestValue #1' => [AccountReceivableInterestValue::class, '0', '0'],
            'AccountReceivableInterestValue #2' => [AccountReceivableInterestValue::class, '10.50', '10.50'],
            'AccountReceivableIsImportedData #1' => [AccountReceivableIsImportedData::class, 'valor', 'valor'],
            'AccountReceivableIsImportedData #2' => [AccountReceivableIsImportedData::class, 'yes', 'yes'],
            'AccountReceivableNetValue #1' => [AccountReceivableNetValue::class, 'valor', 'valor'],
            'AccountReceivableNetValue #2' => [AccountReceivableNetValue::class, 'yes', 'yes'],
            'AccountReceivableOriginalDueDate #1' => [AccountReceivableOriginalDueDate::class, 'valor', 'valor'],
            'AccountReceivableOriginalDueDate #2' => [AccountReceivableOriginalDueDate::class, 'yes', 'yes'],
            'AccountReceivablePaidValue #1' => [AccountReceivablePaidValue::class, '0', '0'],
            'AccountReceivablePaidValue #2' => [AccountReceivablePaidValue::class, '10.50', '10.50'],
            'AccountReceivablePaymentDate #1' => [AccountReceivablePaymentDate::class, 'valor', 'valor'],
            'AccountReceivablePaymentDate #2' => [AccountReceivablePaymentDate::class, 'yes', 'yes'],
            'AccountReceivablePaymentMethodId #1' => [AccountReceivablePaymentMethodId::class, '0', '0'],
            'AccountReceivablePaymentMethodId #2' => [AccountReceivablePaymentMethodId::class, '15', '15'],
            'AccountReceivablePaymentPlanId #1' => [AccountReceivablePaymentPlanId::class, '0', '0'],
            'AccountReceivablePaymentPlanId #2' => [AccountReceivablePaymentPlanId::class, '15', '15'],
            'AccountReceivablePersonId #1' => [AccountReceivablePersonId::class, '0', '0'],
            'AccountReceivablePersonId #2' => [AccountReceivablePersonId::class, '15', '15'],
            'AccountReceivableReceivableAccountId #1' => [AccountReceivableReceivableAccountId::class, 'valor', 'valor'],
            'AccountReceivableReceivableAccountId #2' => [AccountReceivableReceivableAccountId::class, 'yes', 'yes'],
            'AccountReceivableResponsibleId #1' => [AccountReceivableResponsibleId::class, '0', '0'],
            'AccountReceivableResponsibleId #2' => [AccountReceivableResponsibleId::class, '15', '15'],
            'AccountReceivableReturnedValue #1' => [AccountReceivableReturnedValue::class, '0', '0'],
            'AccountReceivableReturnedValue #2' => [AccountReceivableReturnedValue::class, '10.50', '10.50'],
            'AccountReceivableStatus #1' => [AccountReceivableStatus::class, 'aberto', 'aberto'],
            'AccountReceivableStatus #2' => [AccountReceivableStatus::class, 'pago', 'pago'],
            'AccountReceivableStatus #3' => [AccountReceivableStatus::class, 'devolvido', 'devolvido'],
            'AccountReceivableStatus #4' => [AccountReceivableStatus::class, 'estornado', 'estornado'],
            'AccountReceivableStatus #5' => [AccountReceivableStatus::class, '', ''],
            'AccountReceivableTenantId #1' => [AccountReceivableTenantId::class, '0', '0'],
            'AccountReceivableTenantId #2' => [AccountReceivableTenantId::class, '15', '15'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'AccountReceivableBranchId #1' => [AccountReceivableBranchId::class, '-1'],
            'AccountReceivableClearanceDate #1' => [AccountReceivableClearanceDate::class, ''],
            'AccountReceivableClearancePersonId #1' => [AccountReceivableClearancePersonId::class, '-1'],
            'AccountReceivableClearanceType #1' => [AccountReceivableClearanceType::class, ''],
            'AccountReceivableDescription #1' => [AccountReceivableDescription::class, ''],
            'AccountReceivableDiscountValue #1' => [AccountReceivableDiscountValue::class, ''],
            'AccountReceivableDocument #1' => [AccountReceivableDocument::class, ''],
            'AccountReceivableDueDate #1' => [AccountReceivableDueDate::class, ''],
            'AccountReceivableFeeValue #1' => [AccountReceivableFeeValue::class, ''],
            'AccountReceivableFinancialOperatorId #1' => [AccountReceivableFinancialOperatorId::class, '-1'],
            'AccountReceivableGrossValue #1' => [AccountReceivableGrossValue::class, ''],
            'AccountReceivableId #1' => [AccountReceivableId::class, '-1'],
            'AccountReceivableInterestValue #1' => [AccountReceivableInterestValue::class, ''],
            'AccountReceivableIsImportedData #1' => [AccountReceivableIsImportedData::class, ''],
            'AccountReceivableNetValue #1' => [AccountReceivableNetValue::class, ''],
            'AccountReceivableOriginalDueDate #1' => [AccountReceivableOriginalDueDate::class, ''],
            'AccountReceivablePaidValue #1' => [AccountReceivablePaidValue::class, ''],
            'AccountReceivablePaymentDate #1' => [AccountReceivablePaymentDate::class, ''],
            'AccountReceivablePaymentMethodId #1' => [AccountReceivablePaymentMethodId::class, '-1'],
            'AccountReceivablePaymentPlanId #1' => [AccountReceivablePaymentPlanId::class, '-1'],
            'AccountReceivablePersonId #1' => [AccountReceivablePersonId::class, '-1'],
            'AccountReceivableReceivableAccountId #1' => [AccountReceivableReceivableAccountId::class, ''],
            'AccountReceivableResponsibleId #1' => [AccountReceivableResponsibleId::class, '-1'],
            'AccountReceivableReturnedValue #1' => [AccountReceivableReturnedValue::class, ''],
            'AccountReceivableStatus #1' => [AccountReceivableStatus::class, 'valor_invalido'],
            'AccountReceivableTenantId #1' => [AccountReceivableTenantId::class, '-1'],
        ];
    }
}
