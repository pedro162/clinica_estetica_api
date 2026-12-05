<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Logradouro extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    protected $fillable =
        [
            'id',
            'cep',
            'cidade',
            'logradouro',
            'complemento',
            'numero',
            'bloco',
            'tipo',
            'importancia',
            'user_id',
            'user_update_id',
            'active',
            'bairro',
            'estado',
            'tenant_id'
        ];

    // O nome da relação é a chave serializada no JSON consumido pelo frontend.
    public function estado_logradouro() // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    {
        return $this->belongsTo(Estado::class, 'estado', 'id');
    }
}
