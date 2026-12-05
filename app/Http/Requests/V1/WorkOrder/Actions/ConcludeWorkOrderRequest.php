<?php

namespace App\Http\Requests\V1\WorkOrder\Actions;

use Illuminate\Foundation\Http\FormRequest;

class ConcludeWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filial_id' => 'required|integer|exists:App\Filial,id',
            'pessoa_id' => 'required|integer|exists:App\Pessoa,id',
            'rca_id' => 'required|integer|min:1',
        ];
    }
}
