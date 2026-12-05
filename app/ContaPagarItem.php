<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContaPagarItem extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    public const STATUS = ['aberto', 'pago', 'estornado', 'devolvido'];

    protected $primaryKey = 'id';

    protected $table = 'conta_pagar_items';

    protected $fillable = [
        'id',
        'conta_pagar_id',
        'documento',
        'dtPagamento',
        'dtBaixa',
        'descricao',
        'ds_estorno',
        'vrBruto',
        'vrLiquido',
        'vrDevolvido',
        'vrPago',
        'vrTaxa',
        'vrDesconto',
        'vrJuros',
        'status',
        'forma_pagamentos_id',
        'plano_pagamento_id',
        'operador_financeiro_id',
        'caixa_id',
        'tpBaixa',
        'rashBaixa',
        'pessoa_baixa_id',
        'pessoa_estorno_id',
        'pessoa_devolucao_id',
        'user_id',
        'user_update_id',
        'active',
        'tenant_id',
    ];

    /**
     * Parte do principal quitada por este pagamento (sem juros/multa, com o desconto).
     */
    public function valorPrincipal(): float
    {
        return round(
            (float) $this->vrLiquido
            - (float) $this->vrJuros
            - (float) $this->vrTaxa
            + (float) $this->vrDesconto,
            2
        );
    }

    public function contaPagar()
    {
        return $this->belongsTo(ContaPagar::class, 'conta_pagar_id', 'id');
    }

    public function movimentacao()
    {
        return $this->hasMany(FinanceiroMovimentacoe::class, 'sub_referencia_id', 'id')
            ->where('sub_referencia', 'conta_pagar_items');
    }

    public function formaPagamento()
    {
        return $this->belongsTo(FormaPagamento::class, 'forma_pagamentos_id', 'id');
    }

    public function caixa()
    {
        return $this->belongsTo(Caixa::class, 'caixa_id', 'id');
    }
}
