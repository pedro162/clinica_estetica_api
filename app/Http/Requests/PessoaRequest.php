<?php

namespace App\Http\Requests;

use Auth;
use Illuminate\Foundation\Http\FormRequest;

class PessoaRequest extends FormRequest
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
            'name'          => 'required|max:255|min:3',
            'documento'     => 'required|max:14',
            'celular_1'     => 'required',
            'cep'           => 'required|max:9|min:9',
            'logradouro'    => 'required|max:255|min:3',
            'bairro'        => 'required|max:255|min:3',
            'cidade'        => 'required|max:255|min:3',
            'estado'        => 'required|max:2|min:2',

        ];
    }

    public function messages()
    {
        return [
            'name.required'         => __('person.name_required'),
            'name.max'              => __('person.name_max'),
            'name.min'              => __('person.name_min'),
            'documento.required'    => __('person.cpf_required'),
            'documento.max'         => __('person.cpf_max'),
            'celular_1.required'    => __('person.phone_required'),
            'cep.required'          => __('address.zip_required'),
            'cep.max'               => __('address.zip_max'),
            'cep.min'               => __('address.zip_min'),
            'logradouro.required'   => __('address.street_required'),
            'logradouro.max'        => __('address.street_max'),
            'logradouro.min'        => __('address.street_min'),
            'bairro.required'       => __('address.neighborhood_required'),
            'bairro.max'            => __('address.neighborhood_max'),
            'bairro.min'            => __('address.neighborhood_min'),
            'cidade.required'       => __('address.city_required'),
            'cidade.max'            => __('address.city_max'),
            'cidade.min'            => __('address.city_min'),
            'estado.required'       => __('address.state_required'),
            'estado.max'            => __('address.state_acronym_size'),
            'estado.min'            => __('address.state_acronym_size'),

        ];
    }
}
