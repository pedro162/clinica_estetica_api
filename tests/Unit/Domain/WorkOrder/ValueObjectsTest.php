<?php

namespace Tests\Unit\Domain\WorkOrder;

use App\Domain\WorkOrder\ValueObjects\WorkOrderBillingAt;
use App\Domain\WorkOrder\ValueObjects\WorkOrderBillingPersonId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderBranchId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderCancelAt;
use App\Domain\WorkOrder\ValueObjects\WorkOrderCancelPersonId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderCancelReasonId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderConcludeAt;
use App\Domain\WorkOrder\ValueObjects\WorkOrderConcludePersonId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderDiscountPercent;
use App\Domain\WorkOrder\ValueObjects\WorkOrderDiscountValue;
use App\Domain\WorkOrder\ValueObjects\WorkOrderFilePath;
use App\Domain\WorkOrder\ValueObjects\WorkOrderFinalValue;
use App\Domain\WorkOrder\ValueObjects\WorkOrderId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderIncreasePercent;
use App\Domain\WorkOrder\ValueObjects\WorkOrderIncreaseValue;
use App\Domain\WorkOrder\ValueObjects\WorkOrderIsBudget;
use App\Domain\WorkOrder\ValueObjects\WorkOrderIsInvoiced;
use App\Domain\WorkOrder\ValueObjects\WorkOrderObservation;
use App\Domain\WorkOrder\ValueObjects\WorkOrderPersonId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderProfessionalId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderRcaId;
use App\Domain\WorkOrder\ValueObjects\WorkOrderStatus;
use App\Domain\WorkOrder\ValueObjects\WorkOrderTotalValue;
use App\Domain\WorkOrder\ValueObjects\WorkOrderType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio WorkOrder.
 * Cada caso declara a entrada e o valor esperado em __toString().
 */
class ValueObjectsTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testAcceptsValidValues(string $class, mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) new $class($value));
    }

    public static function validValues(): array
    {
        return [
            'WorkOrderBillingAt #1' => [WorkOrderBillingAt::class, 'valor livre', 'valor livre'],
            'WorkOrderBillingAt #2' => [WorkOrderBillingAt::class, '', ''],
            'WorkOrderBillingPersonId #1' => [WorkOrderBillingPersonId::class, 'valor livre', 'valor livre'],
            'WorkOrderBillingPersonId #2' => [WorkOrderBillingPersonId::class, '', ''],
            'WorkOrderBranchId #1' => [WorkOrderBranchId::class, 'valor livre', 'valor livre'],
            'WorkOrderBranchId #2' => [WorkOrderBranchId::class, '', ''],
            'WorkOrderCancelAt #1' => [WorkOrderCancelAt::class, 'valor livre', 'valor livre'],
            'WorkOrderCancelAt #2' => [WorkOrderCancelAt::class, '', ''],
            'WorkOrderCancelPersonId #1' => [WorkOrderCancelPersonId::class, 'valor livre', 'valor livre'],
            'WorkOrderCancelPersonId #2' => [WorkOrderCancelPersonId::class, '', ''],
            'WorkOrderCancelReasonId #1' => [WorkOrderCancelReasonId::class, 'valor livre', 'valor livre'],
            'WorkOrderCancelReasonId #2' => [WorkOrderCancelReasonId::class, '', ''],
            'WorkOrderConcludeAt #1' => [WorkOrderConcludeAt::class, 'valor livre', 'valor livre'],
            'WorkOrderConcludeAt #2' => [WorkOrderConcludeAt::class, '', ''],
            'WorkOrderConcludePersonId #1' => [WorkOrderConcludePersonId::class, 'valor livre', 'valor livre'],
            'WorkOrderConcludePersonId #2' => [WorkOrderConcludePersonId::class, '', ''],
            'WorkOrderDiscountPercent #1' => [WorkOrderDiscountPercent::class, 12.5, '12.5'],
            'WorkOrderDiscountPercent #2' => [WorkOrderDiscountPercent::class, 0.0, '0'],
            'WorkOrderDiscountValue #1' => [WorkOrderDiscountValue::class, 12.5, '12.5'],
            'WorkOrderDiscountValue #2' => [WorkOrderDiscountValue::class, 0.0, '0'],
            'WorkOrderFilePath #1' => [WorkOrderFilePath::class, 'valor livre', 'valor livre'],
            'WorkOrderFilePath #2' => [WorkOrderFilePath::class, '', ''],
            'WorkOrderFinalValue #1' => [WorkOrderFinalValue::class, 12.5, '12.5'],
            'WorkOrderFinalValue #2' => [WorkOrderFinalValue::class, 0.0, '0'],
            'WorkOrderId #1' => [WorkOrderId::class, 'valor livre', 'valor livre'],
            'WorkOrderId #2' => [WorkOrderId::class, '', ''],
            'WorkOrderIncreasePercent #1' => [WorkOrderIncreasePercent::class, 12.5, '12.5'],
            'WorkOrderIncreasePercent #2' => [WorkOrderIncreasePercent::class, 0.0, '0'],
            'WorkOrderIncreaseValue #1' => [WorkOrderIncreaseValue::class, 12.5, '12.5'],
            'WorkOrderIncreaseValue #2' => [WorkOrderIncreaseValue::class, 0.0, '0'],
            'WorkOrderIsBudget #1' => [WorkOrderIsBudget::class, 'valor livre', 'valor livre'],
            'WorkOrderIsBudget #2' => [WorkOrderIsBudget::class, '', ''],
            'WorkOrderIsInvoiced #1' => [WorkOrderIsInvoiced::class, 'valor livre', 'valor livre'],
            'WorkOrderIsInvoiced #2' => [WorkOrderIsInvoiced::class, '', ''],
            'WorkOrderObservation #1' => [WorkOrderObservation::class, 'valor livre', 'valor livre'],
            'WorkOrderObservation #2' => [WorkOrderObservation::class, '', ''],
            'WorkOrderPersonId #1' => [WorkOrderPersonId::class, 'valor livre', 'valor livre'],
            'WorkOrderPersonId #2' => [WorkOrderPersonId::class, '', ''],
            'WorkOrderProfessionalId #1' => [WorkOrderProfessionalId::class, 'valor livre', 'valor livre'],
            'WorkOrderProfessionalId #2' => [WorkOrderProfessionalId::class, '', ''],
            'WorkOrderRcaId #1' => [WorkOrderRcaId::class, 'valor livre', 'valor livre'],
            'WorkOrderRcaId #2' => [WorkOrderRcaId::class, '', ''],
            'WorkOrderStatus #1' => [WorkOrderStatus::class, 'valor livre', 'valor livre'],
            'WorkOrderStatus #2' => [WorkOrderStatus::class, '', ''],
            'WorkOrderTotalValue #1' => [WorkOrderTotalValue::class, 12.5, '12.5'],
            'WorkOrderTotalValue #2' => [WorkOrderTotalValue::class, 0.0, '0'],
            'WorkOrderType #1' => [WorkOrderType::class, 'valor livre', 'valor livre'],
            'WorkOrderType #2' => [WorkOrderType::class, '', ''],
        ];
    }
}
