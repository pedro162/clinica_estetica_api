<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\AccountPayable;

use App\ContaPagar;
use App\ContaPagarItem;
use App\Domain\AccountPayable\Entities\AccountPayable;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountPayableRepository implements AccountPayableRepositoryInterface
{
    protected const ITENS_PER_PAGE = 10;

    /** Saldo do principal em aberto (mesma regra de ContaPagar::saldoPrincipal()). */
    public const SQL_OPEN_AMOUNT = '(IFNULL(cp.vrLiquido, 0) - IFNULL(cp.vrDevolvido, 0)'
        . ' - (IFNULL(cp.vrPago, 0) - IFNULL(cp.vrJuros, 0) - IFNULL(cp.vrTaxa, 0) + IFNULL(cp.vrDesconto, 0)))';

    /** Campos aceitos na ordenação (ordem=campo-direcao). */
    protected const SORTABLE = [
        'id' => 'cp.id',
        'name' => 'pessoas.name',
        'dtVencimento' => 'cp.dtVencimento',
        'vrLiquido' => 'cp.vrLiquido',
        'categoria' => 'cp.categoria',
        'created_at' => 'cp.created_at',
    ];

    /** Filtros por lista de valores separados por vírgula (filtro => coluna). */
    protected const FILTERABLE = [
        'id' => 'cp.id',
        'pessoa_id' => 'cp.pessoa_id',
        'filial_id' => 'cp.filial_id',
        'referencia_id' => 'cp.referencia_id',
        'referencia' => 'cp.referencia',
        'categoria' => 'cp.categoria',
        'status' => 'cp.status',
        'forma_pagamento_id' => 'cp.forma_pagamento_id',
    ];

    public function findById(AccountPayableId $id): ?ContaPagar
    {
        return ContaPagar::with([
            'pessoa.logradouro.estado_logradouro',
            'pessoa.telefone',
            'filial.pessoa.logradouro.estado_logradouro',
            'filial.pessoa.telefone',
            'formaPagamento',
            'planoPagamento',
            'operadorFinanceiro',
        ])->where('active', '=', 'yes')->where('id', '=', (string) $id)->first();
    }

    public function save(AccountPayable $entity): ?ContaPagar
    {
        $user = Auth::user();
        $model = $entity->build();
        $model->user_id = $user->id;
        $model->tenant_id = $user->tenant_id;
        $model->responsavel_id = $model->responsavel_id ?? ($user->pessoa->id ?? null);
        $model->active = 'yes';
        unset($model->id);

        $model->save();

        return $this->findById(new AccountPayableId((string) $model->id));
    }

    public function update(AccountPayable $entity): void
    {
        $data = $entity->toArray();
        $id = $data['id'] ?? null;

        // user_id é o criador do registro e não muda na atualização.
        unset($data['id'], $data['user_id'], $data['tenant_id']);
        $data['user_update_id'] = Auth::user()->id;

        ContaPagar::where('id', '=', $id)->firstOrFail()->update($data);
    }

    public function delete(AccountPayableId $id): void
    {
        $userId = Auth::user()->id;
        $record = ContaPagar::where('id', '=', (string) $id)->firstOrFail();

        foreach ($record->contaPagarItem()->where('active', '=', 'yes')->get() as $item) {
            $item->update(['active' => 'no', 'user_update_id' => $userId]);
            $item->delete();
        }

        $record->update(['active' => 'no', 'user_update_id' => $userId]);
        $record->delete();
    }

    public function sumOpenNetAmounts(AccountPayableId $id): float
    {
        return (float) ContaPagarItem::where('conta_pagar_id', (string) $id)
            ->where('status', 'aberto')
            ->where('active', 'yes')
            ->sum(DB::raw('IFNULL(vrLiquido, 0) - IFNULL(vrJuros, 0) - IFNULL(vrTaxa, 0) + IFNULL(vrDesconto, 0)'));
    }

    public function getAll(array $filter = []): ?array
    {
        $query = DB::table('conta_pagars as cp')
            ->join('pessoas', 'pessoas.id', '=', 'cp.pessoa_id')
            ->leftJoin('filials as fl', 'fl.id', '=', 'cp.filial_id')
            ->leftJoin('pessoas as pesfl', 'pesfl.id', '=', 'fl.pessoa_id')
            ->leftJoin('forma_pagamentos as fp', 'fp.id', '=', 'cp.forma_pagamento_id')
            ->where('cp.active', '=', 'yes')
            ->whereNull('cp.deleted_at');

        $this->applyFilters($query, $filter);

        $query->select(
            'cp.*',
            DB::raw(self::SQL_OPEN_AMOUNT . ' as vrAberto'),
            'fp.cdCobrancaTipo',
            'fp.name as name_cob_tp',
            'pessoas.name',
            'pesfl.name as name_filial'
        );

        $this->applyOrder($query, (string) ($filter['ordem'] ?? 'id-desc'));

        if (!empty($filter['limite']) && (int) $filter['limite'] > 0) {
            $query->limit((int) $filter['limite']);
        }

        if ((int) ($filter['usePaginate'] ?? 0) > 0) {
            $perPage = (int) ($filter['nr_itens_per_page'] ?? 0);
            $records = $query->paginate($perPage > 0 ? min($perPage, 200) : self::ITENS_PER_PAGE);
        } else {
            $records = $query->get();
        }

        if (!empty($filter['to_require'])) {
            $records = collect($records instanceof \Illuminate\Contracts\Pagination\Paginator ? $records->items() : $records)
                ->map(fn ($record) => ['label' => $record->name, 'value' => $record->id])
                ->all();
        }

        return ['registro' => $records];
    }

    protected function applyFilters(Builder $query, array $filter): void
    {
        $list = static fn ($value) => array_values(array_filter(
            array_map('trim', explode(',', (string) $value)),
            fn ($item) => $item !== ''
        ));

        foreach (self::FILTERABLE as $key => $column) {
            if (isset($filter[$key]) && $list($filter[$key])) {
                $query->whereIn($column, $list($filter[$key]));
            }
        }

        $personName = $filter['name_pessoa'] ?? $filter['pessoa_name'] ?? $filter['nmPessoa'] ?? '';

        if (trim((string) $personName) !== '') {
            $query->where('pessoas.name', 'like', '%' . trim((string) $personName) . '%');
        }

        foreach (['documento' => 'cp.documento', 'descricao' => 'cp.descricao'] as $key => $column) {
            if (isset($filter[$key]) && trim((string) $filter[$key]) !== '') {
                $query->where($column, 'like', '%' . trim((string) $filter[$key]) . '%');
            }
        }

        $today = date('Y-m-d');

        if (isset($filter['vencido']) && in_array($filter['vencido'], ['yes', 'no'], true)) {
            $query->where('cp.status', '=', 'aberto')
                ->where('cp.dtVencimento', $filter['vencido'] === 'yes' ? '<' : '>=', $today);
        }

        if (!empty($filter['vence_em_dias']) && (int) $filter['vence_em_dias'] > 0) {
            $query->where('cp.status', '=', 'aberto')
                ->whereBetween('cp.dtVencimento', [$today, date('Y-m-d', strtotime('+' . (int) $filter['vence_em_dias'] . ' days'))]);
        }

        if (!empty($filter['dt_exercicio']) && str_contains((string) $filter['dt_exercicio'], ',')) {
            [$start, $end] = explode(',', (string) $filter['dt_exercicio'], 2);
            $column = in_array($filter['tp_exercicio'] ?? '', ['criacao', 'created_at'], true) ? 'cp.created_at' : 'cp.dtVencimento';

            if ($column === 'cp.created_at') {
                $query->whereBetween($column, [trim($start) . ' 00:00:00', trim($end) . ' 23:59:59']);
            } else {
                $query->whereBetween($column, [trim($start), trim($end)]);
            }
        }
    }

    protected function applyOrder(Builder $query, string $order): void
    {
        foreach (explode(',', $order) as $part) {
            [$field, $direction] = array_pad(explode('-', trim($part), 2), 2, 'asc');
            $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

            if (isset(self::SORTABLE[$field])) {
                $query->orderBy(self::SORTABLE[$field], $direction);
            }
        }
    }
}
