<?php

namespace App\Http\Requests\V1\AccountPayableItem;

use Illuminate\Foundation\Http\FormRequest;

class ReverseAccountPayableItemRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'caixa_id' => 'required|integer|exists:App\Caixa,id',
            'descricao' => 'required|string|min:2|max:255',
        ];
    }

    public function attributes()
    {
        return __('account_payable_item.attributes');
    }
}
