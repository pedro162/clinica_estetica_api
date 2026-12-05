<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Atestado extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    public const TIPOS = ['comparecimento', 'afastamento', 'acompanhante', 'aptidao', 'outro'];

    protected $table = 'atestados';
    protected $fillable = [
        'pessoa_id',
        'profissional_id',
        'filial_id',
        'atendimento_id',
        'tipo',
        'dt_atendimento',
        'hr_inicio',
        'hr_fim',
        'dt_inicio_afastamento',
        'dias_afastamento',
        'cid',
        'exibir_cid',
        'acompanhante_nome',
        'acompanhante_documento',
        'acompanhante_parentesco',
        'texto',
        'registro_profissional',
        'local_emissao',
        'status',
        'ds_cancelamento',
        'dt_cancelamento',
        'user_id',
        'user_update_id',
        'active',
        'tenant_id',
    ];

    protected $casts = [
        'dias_afastamento' => 'integer',
    ];

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id', 'id');
    }

    public function profissional()
    {
        return $this->belongsTo(Profissional::class, 'profissional_id', 'id');
    }

    public function filial()
    {
        return $this->belongsTo(Filial::class, 'filial_id', 'id');
    }

    public function atendimento()
    {
        return $this->belongsTo(Atendimento::class, 'atendimento_id', 'id');
    }
}
