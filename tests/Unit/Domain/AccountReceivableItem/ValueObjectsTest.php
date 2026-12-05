<?php

namespace Tests\Unit\Domain\AccountReceivableItem;

use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemActive;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemBranchId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemCashboxId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemClearanceDate;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemClearanceHash;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemClearancePersonId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemClearanceType;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemDescription;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemDiscountValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemDocument;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemDueDate;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemFeeValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemFinancialOperatorId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemGrossValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemInterestValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemIsImportedData;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemNetValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemOriginalDueDate;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemPaidValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemPaymentDate;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemPaymentMethodId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemPaymentPlanId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemReceivableAccountId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemRefundPersonId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemResponsibleId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemReturnedValue;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemReversalDescription;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemReversalPersonId;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemStatus;
use App\Domain\AccountReceivableItem\ValueObjects\AccountReceivableItemTenantId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio AccountReceivableItem.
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
            'AccountReceivableId #1' => [AccountReceivableId::class, '0', '0'],
            'AccountReceivableId #2' => [AccountReceivableId::class, '15', '15'],
            'AccountReceivableItemActive #1' => [AccountReceivableItemActive::class, 'valor', 'valor'],
            'AccountReceivableItemActive #2' => [AccountReceivableItemActive::class, 'yes', 'yes'],
            'AccountReceivableItemBranchId #1' => [AccountReceivableItemBranchId::class, '0', '0'],
            'AccountReceivableItemBranchId #2' => [AccountReceivableItemBranchId::class, '15', '15'],
            'AccountReceivableItemCashboxId #1' => [AccountReceivableItemCashboxId::class, '0', '0'],
            'AccountReceivableItemCashboxId #2' => [AccountReceivableItemCashboxId::class, '15', '15'],
            'AccountReceivableItemClearanceDate #1' => [AccountReceivableItemClearanceDate::class, 'valor', 'valor'],
            'AccountReceivableItemClearanceDate #2' => [AccountReceivableItemClearanceDate::class, 'yes', 'yes'],
            'AccountReceivableItemClearanceHash #1' => [AccountReceivableItemClearanceHash::class, 'valor', 'valor'],
            'AccountReceivableItemClearanceHash #2' => [AccountReceivableItemClearanceHash::class, 'yes', 'yes'],
            'AccountReceivableItemClearancePersonId #1' => [AccountReceivableItemClearancePersonId::class, '0', '0'],
            'AccountReceivableItemClearancePersonId #2' => [AccountReceivableItemClearancePersonId::class, '15', '15'],
            'AccountReceivableItemClearanceType #1' => [AccountReceivableItemClearanceType::class, 'valor', 'valor'],
            'AccountReceivableItemClearanceType #2' => [AccountReceivableItemClearanceType::class, 'yes', 'yes'],
            'AccountReceivableItemDescription #1' => [AccountReceivableItemDescription::class, 'valor', 'valor'],
            'AccountReceivableItemDescription #2' => [AccountReceivableItemDescription::class, 'yes', 'yes'],
            'AccountReceivableItemDiscountValue #1' => [AccountReceivableItemDiscountValue::class, '0', '0'],
            'AccountReceivableItemDiscountValue #2' => [AccountReceivableItemDiscountValue::class, '10.50', '10.50'],
            'AccountReceivableItemDocument #1' => [AccountReceivableItemDocument::class, 'valor', 'valor'],
            'AccountReceivableItemDocument #2' => [AccountReceivableItemDocument::class, 'yes', 'yes'],
            'AccountReceivableItemDueDate #1' => [AccountReceivableItemDueDate::class, 'valor', 'valor'],
            'AccountReceivableItemDueDate #2' => [AccountReceivableItemDueDate::class, 'yes', 'yes'],
            'AccountReceivableItemFeeValue #1' => [AccountReceivableItemFeeValue::class, '0', '0'],
            'AccountReceivableItemFeeValue #2' => [AccountReceivableItemFeeValue::class, '10.50', '10.50'],
            'AccountReceivableItemFinancialOperatorId #1' => [AccountReceivableItemFinancialOperatorId::class, '0', '0'],
            'AccountReceivableItemFinancialOperatorId #2' => [AccountReceivableItemFinancialOperatorId::class, '15', '15'],
            'AccountReceivableItemGrossValue #1' => [AccountReceivableItemGrossValue::class, 'valor', 'valor'],
            'AccountReceivableItemGrossValue #2' => [AccountReceivableItemGrossValue::class, 'yes', 'yes'],
            'AccountReceivableItemId #1' => [AccountReceivableItemId::class, '0', '0'],
            'AccountReceivableItemId #2' => [AccountReceivableItemId::class, '15', '15'],
            'AccountReceivableItemInterestValue #1' => [AccountReceivableItemInterestValue::class, '0', '0'],
            'AccountReceivableItemInterestValue #2' => [AccountReceivableItemInterestValue::class, '10.50', '10.50'],
            'AccountReceivableItemIsImportedData #1' => [AccountReceivableItemIsImportedData::class, 'valor', 'valor'],
            'AccountReceivableItemIsImportedData #2' => [AccountReceivableItemIsImportedData::class, 'yes', 'yes'],
            'AccountReceivableItemNetValue #1' => [AccountReceivableItemNetValue::class, 'valor', 'valor'],
            'AccountReceivableItemNetValue #2' => [AccountReceivableItemNetValue::class, 'yes', 'yes'],
            'AccountReceivableItemOriginalDueDate #1' => [AccountReceivableItemOriginalDueDate::class, 'valor', 'valor'],
            'AccountReceivableItemOriginalDueDate #2' => [AccountReceivableItemOriginalDueDate::class, 'yes', 'yes'],
            'AccountReceivableItemPaidValue #1' => [AccountReceivableItemPaidValue::class, '0', '0'],
            'AccountReceivableItemPaidValue #2' => [AccountReceivableItemPaidValue::class, '10.50', '10.50'],
            'AccountReceivableItemPaymentDate #1' => [AccountReceivableItemPaymentDate::class, 'valor', 'valor'],
            'AccountReceivableItemPaymentDate #2' => [AccountReceivableItemPaymentDate::class, 'yes', 'yes'],
            'AccountReceivableItemPaymentMethodId #1' => [AccountReceivableItemPaymentMethodId::class, '0', '0'],
            'AccountReceivableItemPaymentMethodId #2' => [AccountReceivableItemPaymentMethodId::class, '15', '15'],
            'AccountReceivableItemPaymentPlanId #1' => [AccountReceivableItemPaymentPlanId::class, '0', '0'],
            'AccountReceivableItemPaymentPlanId #2' => [AccountReceivableItemPaymentPlanId::class, '15', '15'],
            'AccountReceivableItemReceivableAccountId #1' => [AccountReceivableItemReceivableAccountId::class, 'valor', 'valor'],
            'AccountReceivableItemReceivableAccountId #2' => [AccountReceivableItemReceivableAccountId::class, 'yes', 'yes'],
            'AccountReceivableItemRefundPersonId #1' => [AccountReceivableItemRefundPersonId::class, '0', '0'],
            'AccountReceivableItemRefundPersonId #2' => [AccountReceivableItemRefundPersonId::class, '15', '15'],
            'AccountReceivableItemResponsibleId #1' => [AccountReceivableItemResponsibleId::class, '0', '0'],
            'AccountReceivableItemResponsibleId #2' => [AccountReceivableItemResponsibleId::class, '15', '15'],
            'AccountReceivableItemReturnedValue #1' => [AccountReceivableItemReturnedValue::class, '0', '0'],
            'AccountReceivableItemReturnedValue #2' => [AccountReceivableItemReturnedValue::class, '10.50', '10.50'],
            'AccountReceivableItemReversalDescription #1' => [AccountReceivableItemReversalDescription::class, 'valor', 'valor'],
            'AccountReceivableItemReversalDescription #2' => [AccountReceivableItemReversalDescription::class, 'yes', 'yes'],
            'AccountReceivableItemReversalPersonId #1' => [AccountReceivableItemReversalPersonId::class, 'valor', 'valor'],
            'AccountReceivableItemReversalPersonId #2' => [AccountReceivableItemReversalPersonId::class, 'yes', 'yes'],
            'AccountReceivableItemStatus #1' => [AccountReceivableItemStatus::class, 'aberto', 'aberto'],
            'AccountReceivableItemStatus #2' => [AccountReceivableItemStatus::class, 'pago', 'pago'],
            'AccountReceivableItemStatus #3' => [AccountReceivableItemStatus::class, 'devolvido', 'devolvido'],
            'AccountReceivableItemStatus #4' => [AccountReceivableItemStatus::class, 'estornado', 'estornado'],
            'AccountReceivableItemStatus #5' => [AccountReceivableItemStatus::class, '', ''],
            'AccountReceivableItemTenantId #1' => [AccountReceivableItemTenantId::class, '0', '0'],
            'AccountReceivableItemTenantId #2' => [AccountReceivableItemTenantId::class, '15', '15'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'AccountReceivableId #1' => [AccountReceivableId::class, '-1'],
            'AccountReceivableItemActive #1' => [AccountReceivableItemActive::class, ''],
            'AccountReceivableItemBranchId #1' => [AccountReceivableItemBranchId::class, '-1'],
            'AccountReceivableItemCashboxId #1' => [AccountReceivableItemCashboxId::class, '-1'],
            'AccountReceivableItemClearanceDate #1' => [AccountReceivableItemClearanceDate::class, ''],
            'AccountReceivableItemClearanceHash #1' => [AccountReceivableItemClearanceHash::class, ''],
            'AccountReceivableItemClearancePersonId #1' => [AccountReceivableItemClearancePersonId::class, '-1'],
            'AccountReceivableItemClearanceType #1' => [AccountReceivableItemClearanceType::class, ''],
            'AccountReceivableItemDescription #1' => [AccountReceivableItemDescription::class, ''],
            'AccountReceivableItemDiscountValue #1' => [AccountReceivableItemDiscountValue::class, ''],
            'AccountReceivableItemDocument #1' => [AccountReceivableItemDocument::class, ''],
            'AccountReceivableItemDueDate #1' => [AccountReceivableItemDueDate::class, ''],
            'AccountReceivableItemFeeValue #1' => [AccountReceivableItemFeeValue::class, ''],
            'AccountReceivableItemFinancialOperatorId #1' => [AccountReceivableItemFinancialOperatorId::class, '-1'],
            'AccountReceivableItemGrossValue #1' => [AccountReceivableItemGrossValue::class, ''],
            'AccountReceivableItemId #1' => [AccountReceivableItemId::class, '-1'],
            'AccountReceivableItemInterestValue #1' => [AccountReceivableItemInterestValue::class, ''],
            'AccountReceivableItemIsImportedData #1' => [AccountReceivableItemIsImportedData::class, ''],
            'AccountReceivableItemNetValue #1' => [AccountReceivableItemNetValue::class, ''],
            'AccountReceivableItemOriginalDueDate #1' => [AccountReceivableItemOriginalDueDate::class, ''],
            'AccountReceivableItemPaidValue #1' => [AccountReceivableItemPaidValue::class, ''],
            'AccountReceivableItemPaymentDate #1' => [AccountReceivableItemPaymentDate::class, ''],
            'AccountReceivableItemPaymentMethodId #1' => [AccountReceivableItemPaymentMethodId::class, '-1'],
            'AccountReceivableItemPaymentPlanId #1' => [AccountReceivableItemPaymentPlanId::class, '-1'],
            'AccountReceivableItemReceivableAccountId #1' => [AccountReceivableItemReceivableAccountId::class, ''],
            'AccountReceivableItemRefundPersonId #1' => [AccountReceivableItemRefundPersonId::class, '-1'],
            'AccountReceivableItemResponsibleId #1' => [AccountReceivableItemResponsibleId::class, '-1'],
            'AccountReceivableItemReturnedValue #1' => [AccountReceivableItemReturnedValue::class, ''],
            'AccountReceivableItemReversalDescription #1' => [AccountReceivableItemReversalDescription::class, ''],
            'AccountReceivableItemReversalPersonId #1' => [AccountReceivableItemReversalPersonId::class, ''],
            'AccountReceivableItemStatus #1' => [AccountReceivableItemStatus::class, 'valor_invalido'],
            'AccountReceivableItemTenantId #1' => [AccountReceivableItemTenantId::class, '-1'],
        ];
    }
}
