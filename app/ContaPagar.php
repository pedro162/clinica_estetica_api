<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContaPagar extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    /** Categorias de despesa aceitas (rótulos em resources/lang/<locale>/account_payable.php). */
    public const CATEGORIAS = [
        'fornecedores',
        'aluguel',
        'folha_pagamento',
        'impostos',
        'servicos_terceiros',
        'utilidades',
        'marketing',
        'manutencao',
        'materiais',
        'equipamentos',
        'tarifas_bancarias',
        'outros',
    ];

    public const STATUS = ['aberto', 'pago', 'devolvido'];

    protected $primaryKey = 'id';

    protected $table = 'conta_pagars';

    protected $fillable = [
        'id',
        'referencia_id',
        'referencia',
        'pessoa_id',
        'filial_id',
        'categoria',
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
        'forma_pagamento_id',
        'plano_pagamento_id',
        'operador_financeiro_id',
        'responsavel_id',
        'status',
        'importacao_dados',
        'user_id',
        'user_update_id',
        'active',
        'tenant_id',
    ];

    /**
     * Valor do principal já quitado.
     *
     * vrPago acumula o valor final dos pagamentos (principal + juros + multa/taxa - desconto),
     * então juros e taxa são retirados e o desconto obtido é considerado quitado.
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
     * Saldo do principal ainda não pago.
     */
    public function saldoPrincipal(): float
    {
        return round((float) $this->vrLiquido - (float) $this->vrDevolvido - $this->valorPrincipalPago(), 2);
    }

    public function possuiPagamento(): bool
    {
        return (float) $this->vrPago > 0
            || $this->contaPagarItem()->where('active', '=', 'yes')->where('status', '=', 'pago')->exists();
    }

    public function contaPagarItem()
    {
        return $this->hasMany(ContaPagarItem::class, 'conta_pagar_id', 'id');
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
