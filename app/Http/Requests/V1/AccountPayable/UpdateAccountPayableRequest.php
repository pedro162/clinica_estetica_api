<?php

namespace App\Http\Requests\V1\AccountPayable;

use App\ContaPagar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountPayableRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * Valores pagos, juros, multa, desconto e situação mudam somente pelos fluxos de pagamento/estorno.
     */
    public function rules()
    {
        return [
            'pessoa_id' => 'sometimes|integer|exists:App\Pessoa,id',
            'filial_id' => 'sometimes|integer|exists:App\Filial,id',
            'categoria' => ['sometimes', Rule::in(ContaPagar::CATEGORIAS)],
            'descricao' => 'sometimes|string|min:2|max:255',
            'documento' => 'sometimes|nullable|string|max:255',
            'dtVencimento' => 'sometimes|date_format:Y-m-d',
            'vrBruto' => 'sometimes|numeric|gt:0|max:9999999',
            'vrLiquido' => 'sometimes|numeric|gt:0|max:9999999',
            'forma_pagamento_id' => 'sometimes|integer|exists:App\FormaPagamento,id',
            'plano_pagamento_id' => 'sometimes|integer|exists:App\PlanoPagamento,id',
            'operador_financeiro_id' => 'sometimes|nullable|integer|exists:App\OperadorFinanceiro,id',
            'responsavel_id' => 'sometimes|nullable|integer|exists:App\Pessoa,id',
        ];
    }

    public function attributes()
    {
        return __('account_payable.attributes');
    }
}
