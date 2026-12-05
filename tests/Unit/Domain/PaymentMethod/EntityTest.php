<?php

namespace Tests\Unit\Domain\PaymentMethod;

use App\Domain\PaymentMethod\Entities\PaymentMethod;
use App\FormaPagamento;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade PaymentMethod <-> model FormaPagamento. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return PaymentMethod::class;
    }

    protected function model(): string
    {
        return FormaPagamento::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '3',
            'filial_id' => '1',
            'name' => 'Cartão',
            'tipo' => 'cartao_credito',
            'cdCobrancaTipo' => 'CC',
            'tpPagamento' => 'a prazo',
            'hasComissao' => 'no',
            'hasLimiteDeCredito' => 'no',
            'hasAcertoBalcao' => 'no',
            'hasAcertoCaixa' => 'yes',
            'hasEntrada' => 'no',
            'hasOperadorFinanceiro' => 'yes',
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
            'tipo' => 'type',
            'cdCobrancaTipo' => 'billingCode',
            'tpPagamento' => 'paymentType',
            'hasComissao' => 'hasCommission',
            'hasLimiteDeCredito' => 'hasCreditLimit',
            'hasAcertoBalcao' => 'hasCounterAdjustment',
            'hasAcertoCaixa' => 'hasCashAdjustment',
            'hasEntrada' => 'hasDownPayment',
            'hasOperadorFinanceiro' => 'hasFinancialOperator',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
