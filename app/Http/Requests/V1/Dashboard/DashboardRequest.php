<?php

namespace App\Http\Requests\V1\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DashboardRequest extends FormRequest
{
    /** Período máximo aceito (dias). */
    public const MAX_DAYS = 366;

    /**
     * Indicadores financeiros não são exibidos para usuários externos (clientes).
     */
    public function authorize()
    {
        return $this->user() && $this->user()->type !== 'external';
    }

    public function rules()
    {
        return [
            'dt_inicio' => 'sometimes|nullable|date_format:Y-m-d',
            'dt_fim' => 'sometimes|nullable|date_format:Y-m-d|after_or_equal:dt_inicio',
            'filial_id' => 'sometimes|nullable|integer|exists:App\Filial,id',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $start = $this->input('dt_inicio');
            $end = $this->input('dt_fim');

            if ($start && $end && !$validator->errors()->hasAny(['dt_inicio', 'dt_fim'])) {
                $days = (new \DateTime($start))->diff(new \DateTime($end))->days + 1;

                if ($days > self::MAX_DAYS) {
                    $validator->errors()->add('dt_fim', __('dashboard.period_too_long', ['days' => self::MAX_DAYS]));
                }
            }
        });
    }

    public function attributes()
    {
        return __('dashboard.attributes');
    }

    protected function failedAuthorization()
    {
        throw new \Illuminate\Auth\Access\AuthorizationException(__('dashboard.forbidden'));
    }
}
