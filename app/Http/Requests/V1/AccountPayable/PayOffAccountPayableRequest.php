<?php

namespace App\Http\Requests\V1\AccountPayable;

use Illuminate\Foundation\Http\FormRequest;

class PayOffAccountPayableRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * vr_pago é o principal pago; o valor que sai do caixa é
     * vr_pago + vr_juros + vr_multa + vr_acrescimo - vr_desconto.
     */
    public function rules()
    {
        return [
            'caixa_id' => 'required|integer|exists:App\Caixa,id',
            'vr_pago' => 'required_without:vr_final|nullable|numeric|gt:0',
            'vr_final' => 'sometimes|nullable|numeric|gt:0',
            'vr_juros' => 'sometimes|nullable|numeric|min:0',
            'vr_multa' => 'sometimes|nullable|numeric|min:0',
            'vr_acrescimo' => 'sometimes|nullable|numeric|min:0',
            'vr_desconto' => 'sometimes|nullable|numeric|min:0',
            'documento' => 'sometimes|nullable|string|max:255',
            'ds_observacao' => 'required|string|min:2|max:255',
        ];
    }

    public function attributes()
    {
        return __('account_payable.attributes');
    }
}
