<?php

namespace App\Http\Requests\V1\WorkOrder\Actions;

use Illuminate\Foundation\Http\FormRequest;

class AddItemWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'servico_id' => 'required|integer|exists:App\Servico,id',
            'qtd' => 'required|numeric|gt:0',
            'vrItem' => 'required|numeric|min:0.01',
            'pct_desconto' => 'nullable|numeric|min:0|max:100',
            'vrItemBruto' => 'nullable|numeric|min:0',
            'os_item_id' => 'nullable|integer|min:1',
        ];
    }
}
