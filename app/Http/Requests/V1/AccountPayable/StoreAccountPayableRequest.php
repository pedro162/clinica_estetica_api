<?php

namespace App\Http\Requests\V1\AccountPayable;

use App\ContaPagar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountPayableRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'pessoa_id' => 'required|integer|exists:App\Pessoa,id',
            'filial_id' => 'required|integer|exists:App\Filial,id',
            'categoria' => ['required', Rule::in(ContaPagar::CATEGORIAS)],
            'descricao' => 'required|string|min:2|max:255',
            'documento' => 'sometimes|nullable|string|max:255',
            'dtVencimento' => 'required|date_format:Y-m-d',
            'vrBruto' => 'required_without:vrLiquido|nullable|numeric|gt:0|max:9999999',
            'vrLiquido' => 'required_without:vrBruto|nullable|numeric|gt:0|max:9999999',
            'forma_pagamento_id' => 'required|integer|exists:App\FormaPagamento,id',
            'plano_pagamento_id' => 'required|integer|exists:App\PlanoPagamento,id',
            'operador_financeiro_id' => 'sometimes|nullable|integer|exists:App\OperadorFinanceiro,id',
            'responsavel_id' => 'sometimes|nullable|integer|exists:App\Pessoa,id',
            'referencia' => 'sometimes|nullable|string|max:255',
            'referencia_id' => 'sometimes|nullable|integer',
            // Pagamento à vista: informe o caixa de onde sai o valor.
            'caixa_id' => 'sometimes|nullable|integer|exists:App\Caixa,id',
        ];
    }

    public function attributes()
    {
        return __('account_payable.attributes');
    }
}
