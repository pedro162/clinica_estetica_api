<?php

namespace App\Validators\AccountReceivable;

use App\FormaPagamento;
use App\Pessoa;
use App\Utilitarios;
use Illuminate\Support\Facades\Log;

class AccountReceivableValidator
{
    public function validaGerCobranca(int $idPessoa, float $vrCobranca, int $idFormaPagamento, int $idPlanoPagamento, $idOperadorFinanceiro = null, array $dados = []): array
    {
        $erros = [];

        $objFormaPagamento      = FormaPagamento::where('active', '=', 'yes')->where('id', '=', $idFormaPagamento)->first();
        Log::info('Payment Method Object: ' . print_r($objFormaPagamento, true));
        $objPlanoPagamento      = $objFormaPagamento->planoPagamento()->where('plano_pagamentos.active', '=', 'yes')->where('plano_pagamentos.id', '=', $idPlanoPagamento)->first(); //PlanoPagamento::where('active','=', 'yes')->where('id', '=' $idPlanoPagamento)->first();
        $objOperadorFinanceiro  = $objFormaPagamento->operadorFinanceiro()->where('operador_financeiros.active', '=', 'yes')->where('operador_financeiros.id', '=', $idOperadorFinanceiro)->first();
        $objPessoa              = Pessoa::where('active', '=', 'yes')->where('id', '=', $idPessoa)->first();

        $vrCobranca   = Utilitarios::removeMaskMoney($vrCobranca);

        if (!$objPessoa) {
            $erros[] = __('messages.person_code_not_found', ['id' => $idPessoa]);
        }

        if (!$objFormaPagamento) {
            $erros[] = __('messages.payment_method_not_found', ['id' => $idFormaPagamento]);
        }

        if (!$objPlanoPagamento) {
            $erros[] = __('messages.payment_plan_not_found', ['id' => $idPlanoPagamento]);
        }

        if (!$objOperadorFinanceiro) {
            if ($objFormaPagamento->hasOperadorFinanceiro == 'yes') {
                $erros[] = __('messages.financial_operator_not_found', ['id' => $idOperadorFinanceiro]);
            }
        }

        if (!$vrCobranca) {
            $erros[] = __('account_receivable.invalid_charge_amount');
        }

        return $erros;
    }
}
