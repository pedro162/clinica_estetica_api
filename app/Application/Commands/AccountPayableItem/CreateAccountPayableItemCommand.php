<?php

namespace App\Application\Commands\AccountPayableItem;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;

/**
 * Dados de entrada dos pagamentos (parcelas/baixas) do contas a pagar.
 */
class CreateAccountPayableItemCommand extends CreateAccountPayableCommand
{
    protected const FIELDS = [
        'id' => ['id'],
        'payableAccountId' => ['payableAccountId', 'conta_pagar_id'],
        'document' => ['document', 'documento'],
        'paymentDate' => ['paymentDate', 'dtPagamento'],
        'clearanceDate' => ['clearanceDate', 'dtBaixa'],
        'description' => ['description', 'descricao'],
        'reversalDescription' => ['reversalDescription', 'ds_estorno'],
        'grossValue' => ['grossValue', 'vrBruto'],
        'netValue' => ['netValue', 'vrLiquido'],
        'returnedValue' => ['returnedValue', 'vrDevolvido'],
        'paidValue' => ['paidValue', 'vrPago'],
        'feeValue' => ['feeValue', 'vrTaxa'],
        'discountValue' => ['discountValue', 'vrDesconto'],
        'interestValue' => ['interestValue', 'vrJuros'],
        'status' => ['status'],
        'paymentMethodId' => ['paymentMethodId', 'forma_pagamentos_id'],
        'paymentPlanId' => ['paymentPlanId', 'plano_pagamento_id'],
        'financialOperatorId' => ['financialOperatorId', 'operador_financeiro_id'],
        'cashboxId' => ['cashboxId', 'caixa_id'],
        'clearanceType' => ['clearanceType', 'tpBaixa'],
        'clearanceHash' => ['clearanceHash', 'rashBaixa'],
        'clearancePersonId' => ['clearancePersonId', 'pessoa_baixa_id'],
        'reversalPersonId' => ['reversalPersonId', 'pessoa_estorno_id'],
        'refundPersonId' => ['refundPersonId', 'pessoa_devolucao_id'],
        'userId' => ['userId', 'user_id'],
        'userUpdateId' => ['userUpdateId', 'user_update_id'],
        'tenantId' => ['tenantId', 'tenant_id'],
        'active' => ['active'],
    ];
}
