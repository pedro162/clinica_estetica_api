<?php

namespace App\Http\Requests\V1\AccountPayableItem;

use Illuminate\Foundation\Http\FormRequest;

class GetAllAccountPayableItemRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'status' => 'sometimes|nullable|string',
            'dt_exercicio' => ['sometimes', 'nullable', 'regex:/^\d{4}-\d{2}-\d{2},\d{4}-\d{2}-\d{2}$/'],
            'tp_exercicio' => 'sometimes|nullable|in:dtBaixa,dtPagamento,created_at',
            'usePaginate' => 'sometimes|nullable|integer',
            'nr_itens_per_page' => 'sometimes|nullable|integer|min:1|max:200',
        ];
    }

    public function attributes()
    {
        return __('account_payable_item.attributes');
    }
}
