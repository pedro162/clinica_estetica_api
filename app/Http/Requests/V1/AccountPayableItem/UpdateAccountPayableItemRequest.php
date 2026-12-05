<?php

namespace App\Http\Requests\V1\AccountPayableItem;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAccountPayableItemRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * Valores e situação são controlados pela baixa/estorno; aqui só os dados descritivos.
     */
    public function rules()
    {
        return [
            'documento' => 'sometimes|nullable|string|max:255',
            'descricao' => 'sometimes|nullable|string|max:255',
            'dtPagamento' => 'sometimes|nullable|date_format:Y-m-d',
        ];
    }

    public function attributes()
    {
        return __('account_payable_item.attributes');
    }
}
