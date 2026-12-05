<?php

namespace Tests\Unit\Domain\AccountReceivable;

use App\Domain\AccountReceivable\Entities\AccountReceivable;
use App\ContaReceber;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade AccountReceivable <-> model ContaReceber. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return AccountReceivable::class;
    }

    protected function model(): string
    {
        return ContaReceber::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '11',
            'descricao' => 'Mensalidade',
            'status' => 'aberto',
            'filial_id' => '1',
            'documento' => 'NF-1',
            'dtVencimentoOriginal' => '2026-12-10',
            'dtVencimento' => '2026-12-15',
            'vrBruto' => '100',
            'vrLiquido' => '95',
            'vrDevolvido' => '0',
            'vrPago' => '10',
            'vrTaxa' => '1',
            'vrDesconto' => '5',
            'vrJuros' => '2',
            'importacao_dados' => 'no',
            'forma_pagamento_id' => '3',
            'plano_pagamento_id' => '2',
            'operador_financeiro_id' => '6',
            'responsavel_id' => '2',
            'pessoa_id' => '8',
            'referencia' => 'ordem_servicos',
            'referencia_id' => '40',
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
            'filial_id' => 'branchId',
            'documento' => 'document',
            'dtVencimentoOriginal' => 'originalDueDate',
            'dtVencimento' => 'dueDate',
            'vrBruto' => 'grossValue',
            'vrLiquido' => 'netValue',
            'vrDevolvido' => 'returnedValue',
            'vrPago' => 'paidValue',
            'vrTaxa' => 'feeValue',
            'vrDesconto' => 'discountValue',
            'vrJuros' => 'interestValue',
            'importacao_dados' => 'isImportedData',
            'forma_pagamento_id' => 'paymentMethodId',
            'plano_pagamento_id' => 'paymentPlanId',
            'operador_financeiro_id' => 'financialOperatorId',
            'responsavel_id' => 'responsibleId',
            'pessoa_id' => 'personId',
            'referencia' => 'reference',
            'referencia_id' => 'referenceId',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
