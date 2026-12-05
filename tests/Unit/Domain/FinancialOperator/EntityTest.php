<?php

namespace Tests\Unit\Domain\FinancialOperator;

use App\Domain\FinancialOperator\Entities\FinancialOperator;
use App\OperadorFinanceiro;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade FinancialOperator <-> model OperadorFinanceiro. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return FinancialOperator::class;
    }

    protected function model(): string
    {
        return OperadorFinanceiro::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '6',
            'filial_id' => '1',
            'pessoa_id' => '8',
            'vrTarifa' => '2.5',
            'vrDesconto' => '1',
            'vrPorcentagemDesconto' => '5',
            'nrRemessaAtual' => '12',
            'nrNossoNumero' => '000123',
            'qtdDiasProtesto' => '10',
            'isAssumeDuplicata' => 'no',
            'tpLocalAtualizacaoBoleto' => 'banco',
            'isPadrao' => 'yes',
            'isLiberado' => 'yes',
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
            'pessoa_id' => 'personId',
            'vrTarifa' => 'tariffValue',
            'vrDesconto' => 'discountValue',
            'vrPorcentagemDesconto' => 'discountPercentage',
            'nrRemessaAtual' => 'currentRemittanceNumber',
            'nrNossoNumero' => 'ourNumber',
            'qtdDiasProtesto' => 'protestDaysQuantity',
            'isAssumeDuplicata' => 'assumeDuplicata',
            'tpLocalAtualizacaoBoleto' => 'boletoUpdateLocationType',
            'isPadrao' => 'isDefault',
            'isLiberado' => 'isReleased',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
