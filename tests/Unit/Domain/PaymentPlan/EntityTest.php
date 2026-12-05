<?php

namespace Tests\Unit\Domain\PaymentPlan;

use App\Domain\PaymentPlan\Entities\PaymentPlan;
use App\PlanoPagamento;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade PaymentPlan <-> model PlanoPagamento. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return PaymentPlan::class;
    }

    protected function model(): string
    {
        return PlanoPagamento::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '2',
            'filial_id' => '1',
            'name' => '3x',
            'descricao' => 'Três parcelas',
            'diasmedios' => '30',
            'qtdParcelas' => '3',
            'desdobrarDuplicataManual' => 'no',
            'gerarDuplicataManual' => 'no',
            'isAtiva' => 'yes',
            'isAberto' => 'no',
            'qtdMinParcelas' => '1',
            'qtd_dias_pri_parcela' => '30',
            'qtdDiasIntervaloParcelas' => '30',
            'exibe_balcao' => 'yes',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'filial_id' => 'branchId',
            'descricao' => 'description',
            'diasmedios' => 'averageDays',
            'qtdParcelas' => 'installmentQuantity',
            'desdobrarDuplicataManual' => 'manualInvoiceSplit',
            'gerarDuplicataManual' => 'generateInvoiceManually',
            'isAtiva' => 'isActive',
            'isAberto' => 'isOpen',
            'qtdMinParcelas' => 'minInstallments',
            'qtd_dias_pri_parcela' => 'firstInstallmentDays',
            'qtdDiasIntervaloParcelas' => 'installmentIntervalDays',
            'exibe_balcao' => 'showAtCounter',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
