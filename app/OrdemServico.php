<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrdemServico extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    protected $table = 'ordem_servicos';
    protected $primaryKey = 'id';
    protected $fillable = [
        'vrTotal',
        'status',
        'observacao',
        'dsArquivo',
        'pessoa_id',
        'pessoa_rca_id',
        'filial_id',
        'user_id',
        'user_update_id',
        'active',
        'vr_final',
        'vr_desconto',
        'pct_acrescimo',
        'vr_acrescimo',
        'pct_desconto',
        'is_faturado',
        'td_faturamento',
        'td_cancelamento',
        'td_conclusao',
        'pess_fat_id',
        'pess_cancel_id',
        'pess_concl_id',
        'profissional_id',
        'mt_calcel_id',
        'type',
        'is_orcamento',
        'tenant_id'
    ];

    public function getTable()
    {
        return $this->table;
    }

    public function cobrancaReceber()
    {
        return $this->belongsToMany(ContaReceber::class);
    }

    public function item()
    {
        return $this->hasMany(ServicoItem::class, 'ordem_servico_id', 'id');
    }

    public function cobranca()
    {
        return $this->hasMany(OrdemServicoCobranca::class, 'ordem_servico_id', 'id');
    }

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id', 'id');
    }

    public function profissional()
    {
        return $this->belongsTo(Profissional::class, 'profissional_id', 'id');
    }

    public function rca()
    {
        // pessoa_rca_id referencia pessoas.id (pessoa do vendedor), não rcas.id.
        return $this->belongsTo(Rca::class, 'pessoa_rca_id', 'pessoa_id');
    }

    public function filial()
    {
        return $this->belongsTo(Filial::class, 'filial_id', 'id');
    }

    public function servico()
    {
        return $this->hasMany(ServicoItem::class, 'ordem_servico_id', 'id');
    }
}
