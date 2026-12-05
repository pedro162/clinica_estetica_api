<?php

namespace App\Http\Requests\V1\AccountPayableItem;

use Illuminate\Foundation\Http\FormRequest;

class StoreAccountPayableItemRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * vrBruto é o principal programado; juros, multa (vrTaxa) e desconto compõem o valor do pagamento.
     */
    public function rules()
    {
        return [
            'conta_pagar_id' => 'required|integer|exists:App\ContaPagar,id',
            'vrBruto' => 'required|numeric|gt:0',
            'vrJuros' => 'sometimes|nullable|numeric|min:0',
            'vrTaxa' => 'sometimes|nullable|numeric|min:0',
            'vrDesconto' => 'sometimes|nullable|numeric|min:0',
            'dtPagamento' => 'sometimes|nullable|date_format:Y-m-d',
            'documento' => 'sometimes|nullable|string|max:255',
            'descricao' => 'sometimes|nullable|string|max:255',
            'forma_pagamentos_id' => 'sometimes|nullable|integer|exists:App\FormaPagamento,id',
        ];
    }

    public function attributes()
    {
        return __('account_payable_item.attributes');
    }
}
