<?php

namespace App;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentoEmitido extends Model
{
    use SoftDeletes;
    use BelongsToTenant;

    public const TIPOS = ['recibo_receber', 'recibo_pagar', 'ficha', 'atestado', 'outro'];
    public const CANAIS = ['email', 'whatsapp', 'link'];

    protected $table = 'documentos_emitidos';
    protected $fillable = [
        'tipo',
        'referencia',
        'referencia_id',
        'pessoa_id',
        'titulo',
        'html',
        'token_hash',
        'expires_at',
        'acessos',
        'ultimo_acesso_at',
        'canal',
        'destino',
        'user_id',
        'active',
        'tenant_id',
    ];

    /** O HTML e o hash do token nunca saem nas respostas da API autenticada. */
    protected $hidden = ['html', 'token_hash'];

    protected $casts = [
        'expires_at' => 'datetime',
        'ultimo_acesso_at' => 'datetime',
    ];

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function pessoa()
    {
        return $this->belongsTo(Pessoa::class, 'pessoa_id', 'id');
    }
}
