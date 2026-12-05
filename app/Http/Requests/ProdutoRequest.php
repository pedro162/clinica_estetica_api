<?php

namespace App\Http\Requests;

use Auth;
use Illuminate\Foundation\Http\FormRequest;

class ProdutoRequest extends FormRequest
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
            'name' => 'required',
            'description' => 'required',
            'marca_id' => 'required',
            'imagem' => 'required',
            'categoria_id' => 'required'

        ];
    }

    public function messages()
    {
        return [
            'name.required' => __('product.name_required'),
            'description.required' => __('product.description_required'),
            'marca_id.required' => __('product.brand_required'),
            'imagem.required' => __('product.image_required'),
            'categoria_id.required' => __('product.category_required')

        ];
    }
}
