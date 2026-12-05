<?php

namespace App\Http\Requests\V1\AccountReceivableItem;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAccountReceivableItemRequest extends FormRequest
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
        // Valores e situação da parcela são controlados pelos fluxos de baixa/estorno;
        // pela atualização só é permitido alterar os dados descritivos.
        return [
            'descricao' => 'nullable|sometimes|max:255',
            'documento' => 'nullable|sometimes|max:255',
            'dtPagamento' => 'nullable|sometimes|date|date_format:Y-m-d',
            'user_update_id' => 'nullable|sometimes|exists:App\User,id',
        ];
    }
}
