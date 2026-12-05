<?php

namespace App\Http\Requests\V1\AccountPayable;

use Illuminate\Foundation\Http\FormRequest;

class GetAllAccountPayableRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'status' => 'sometimes|nullable|string',
            'categoria' => 'sometimes|nullable|string',
            'vencido' => 'sometimes|nullable|in:yes,no',
            'vence_em_dias' => 'sometimes|nullable|integer|min:1|max:365',
            'dt_exercicio' => ['sometimes', 'nullable', 'regex:/^\d{4}-\d{2}-\d{2},\d{4}-\d{2}-\d{2}$/'],
            'tp_exercicio' => 'sometimes|nullable|in:vencimento,criacao,created_at',
            'usePaginate' => 'sometimes|nullable|integer',
            'nr_itens_per_page' => 'sometimes|nullable|integer|min:1|max:200',
        ];
    }

    public function attributes()
    {
        return __('account_payable.attributes');
    }
}
