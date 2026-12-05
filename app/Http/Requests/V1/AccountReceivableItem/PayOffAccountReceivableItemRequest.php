<?php

namespace App\Http\Requests\V1\AccountReceivableItem;

use Illuminate\Foundation\Http\FormRequest;

class PayOffAccountReceivableItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'caixa_id' => 'required|integer|exists:App\Caixa,id',
            'ds_observacao' => 'nullable|max:255|min:2',
        ];
    }
}
