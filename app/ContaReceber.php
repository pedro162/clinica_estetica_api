<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContaReceber extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    protected $primaryKey = 'id';

    protected $table = 'conta_recebers';

    protected $fillable = [
        'id',
        'referencia_id',
        'referencia',
        'pessoa_id',
        'descricao',
        'documento',
        'dtVencimentoOriginal',
        'dtVencimento',
        'vrBruto',
        'vrLiquido',
        'vrDevolvido',
        'vrPago',
        'vrTaxa',
        'vrDesconto',
        'vrJuros',
        'user_id',
        'user_update_id',
        'active',
        'responsavel_id',
        'importacao_dados',
        'filial_id',
        'forma_pagamento_id',
        'plano_pagamento_id',
        'operador_financeiro_id',
        'status',
        'tenant_id'
    ];

    /**
     * Valor do principal já quitado.
     *
     * vrPago acumula o valor final das baixas (principal + juros + taxa/multa - desconto),
     * então juros e taxa são retirados e o desconto concedido é considerado quitado.
     */
    public function valorPrincipalPago(): float
    {
        return round(
            (float) $this->vrPago
            - (float) $this->vrJuros
            - (float) $this->vrTaxa
            + (float) $this->vrDesconto,
            2
        );
    }

    /**
     * Saldo do principal ainda não quitado.
     */
    public function saldoPrincipal(): float
    {
        return round((float) $this->vrLiquido - (float) $this->vrDevolvido - $this->valorPrincipalPago(), 2);
    }

    public function contaReceberItem()
    {
        return $this->hasMany(ContaReceberItem::class, 'conta_receber_id', 'id');
    }

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id', 'id');
    }

    public function filial()
    {
        return $this->belongsTo(Filial::class, 'filial_id', 'id');
    }

    public function formaPagamento()
    {
        return $this->belongsTo(FormaPagamento::class, 'forma_pagamento_id', 'id');
    }

    public function planoPagamento()
    {
        return $this->belongsTo(PlanoPagamento::class, 'plano_pagamento_id', 'id');
    }

    public function operadorFinanceiro()
    {
        return $this->belongsTo(OperadorFinanceiro::class, 'operador_financeiro_id', 'id');
    }
}
