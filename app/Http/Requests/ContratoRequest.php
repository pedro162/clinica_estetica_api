<?php

namespace App\Http\Requests;

use Auth;
use Illuminate\Foundation\Http\FormRequest;

class ContratoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if (Auth::check()) {
            return true;
        }
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'filial_id' => 'required|numeric|min:1',
            'vrAdesao' => 'numeric|min:0',
            'vrContrato' => 'required|numeric|min:001',
            'dtVencimento' => 'required|date',
            'isLiberaCatraca' => 'required',
        ];
    }


    public function messages()
    {
        return [
            'filial_id.required'            => __('contract.invalid_branch'),
            'filial_id.numeric'             => __('contract.invalid_branch_code'),
            'filial_id.min'                 => __('contract.branch_greater_than_zero'),
            'vrAdesao.numeric'              => __('contract.invalid_membership_fee'),
            'vrAdesao.min'                  => __('contract.negative_membership_fee'),
            'vrContrato.required'           => __('contract.value_required'),
            'vrContrato.numeric'            => __('contract.value_numeric'),
            'vrContrato.min'                => __('contract.value_greater_than_zero'),
            'isLiberaCatraca.required'      => __('contract.turnstile_required'),
            //'isLiberaCatraca.boolean'       =>'Valor inválido para liberação da catraca',

        ];
    }
}
