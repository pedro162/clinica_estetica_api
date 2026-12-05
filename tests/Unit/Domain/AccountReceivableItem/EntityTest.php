<?php

namespace Tests\Unit\Domain\AccountReceivableItem;

use App\Domain\AccountReceivableItem\Entities\AccountReceivableItem;
use App\ContaReceberItem;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade AccountReceivableItem <-> model ContaReceberItem. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return AccountReceivableItem::class;
    }

    protected function model(): string
    {
        return ContaReceberItem::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '21',
            'descricao' => 'Parcela 1',
            'documento' => 'NF-1',
            'status' => 'pago',
            'vrBruto' => '100',
            'vrLiquido' => '95',
            'vrDevolvido' => '0',
            'vrPago' => '95',
            'vrTaxa' => '1',
            'vrDesconto' => '5',
            'vrJuros' => '2',
            'forma_pagamentos_id' => '3',
            'plano_pagamento_id' => '2',
            'operador_financeiro_id' => '6',
            'dtPagamento' => '2026-12-05',
            'dtBaixa' => '2026-12-05 10:00:00',
            'conta_receber_id' => '11',
            'pessoa_baixa_id' => '2',
            'tpBaixa' => 'caixa',
            'rashBaixa' => 'abc123',
            'caixa_id' => '4',
            'pessoa_devolucao_id' => '2',
            'pessoa_estorno_id' => '2',
            'ds_estorno' => 'Duplicado',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'descricao' => 'description',
            'documento' => 'document',
            'vrBruto' => 'grossValue',
            'vrLiquido' => 'netValue',
            'vrDevolvido' => 'returnedValue',
            'vrPago' => 'paidValue',
            'vrTaxa' => 'feeValue',
            'vrDesconto' => 'discountValue',
            'vrJuros' => 'interestValue',
            'forma_pagamentos_id' => 'paymentMethodId',
            'plano_pagamento_id' => 'paymentPlanId',
            'operador_financeiro_id' => 'financialOperatorId',
            'dtPagamento' => 'paymentDate',
            'dtBaixa' => 'clearanceDate',
            'conta_receber_id' => 'receivableAccountId',
            'pessoa_baixa_id' => 'clearancePersonId',
            'tpBaixa' => 'clearanceType',
            'rashBaixa' => 'clearanceHash',
            'caixa_id' => 'cashboxId',
            'pessoa_devolucao_id' => 'refundPersonId',
            'pessoa_estorno_id' => 'reversalPersonId',
            'ds_estorno' => 'reversalDescription',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
