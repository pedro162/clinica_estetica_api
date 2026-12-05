<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\AccountPayableItem;

use App\ContaPagarItem;
use App\Domain\AccountPayableItem\Entities\AccountPayableItem;
use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemId;
use Illuminate\Support\Facades\Auth;

class AccountPayableItemRepository implements AccountPayableItemRepositoryInterface
{
    protected const ITENS_PER_PAGE = 15;

    /** Colunas aceitas na ordenação e no filtro de período. */
    protected const SORTABLE = ['id', 'dtBaixa', 'dtPagamento', 'created_at', 'vrLiquido', 'conta_pagar_id'];
    protected const PERIOD_COLUMNS = ['dtBaixa', 'dtPagamento', 'created_at'];

    public function findById(AccountPayableItemId $id): ?ContaPagarItem
    {
        return ContaPagarItem::with([
            'contaPagar.pessoa',
            'contaPagar.filial.pessoa',
            'movimentacao',
            'formaPagamento',
            'caixa',
        ])->where('active', '=', 'yes')->where('id', '=', (string) $id)->first();
    }

    public function save(AccountPayableItem $entity): ?ContaPagarItem
    {
        $user = Auth::user();
        $model = $entity->build();
        $model->user_id = $user->id;
        $model->tenant_id = $user->tenant_id;
        $model->active = 'yes';
        unset($model->id);

        $model->save();

        return $this->findById(new AccountPayableItemId((string) $model->id));
    }

    public function update(AccountPayableItem $entity): void
    {
        $data = $entity->toArray();
        $id = $data['id'] ?? null;

        unset($data['id'], $data['user_id'], $data['tenant_id']);
        $data['user_update_id'] = Auth::user()->id;

        ContaPagarItem::where('id', '=', $id)->firstOrFail()->update($data);
    }

    public function delete(AccountPayableItemId $id): void
    {
        $record = ContaPagarItem::where('id', '=', (string) $id)->firstOrFail();
        $record->update(['active' => 'no', 'user_update_id' => Auth::user()->id]);
        $record->delete();
    }

    public function getAll(array $filter = []): ?array
    {
        $list = static fn ($value) => array_values(array_filter(
            array_map('trim', explode(',', (string) $value)),
            fn ($item) => $item !== ''
        ));

        $query = ContaPagarItem::with(['formaPagamento', 'contaPagar.pessoa', 'contaPagar.filial.pessoa', 'caixa'])
            ->where('active', 'yes');

        foreach (['id', 'conta_pagar_id', 'status', 'caixa_id'] as $key) {
            if (isset($filter[$key]) && $list($filter[$key])) {
                $query->whereIn($key, $list($filter[$key]));
            }
        }

        if (isset($filter['filial_id']) && $list($filter['filial_id'])) {
            $query->whereHas('contaPagar', fn ($sub) => $sub->whereIn('filial_id', $list($filter['filial_id'])));
        }

        if (isset($filter['pessoa_id']) && $list($filter['pessoa_id'])) {
            $query->whereHas('contaPagar', fn ($sub) => $sub->whereIn('pessoa_id', $list($filter['pessoa_id'])));
        }

        $personName = trim((string) ($filter['name_pessoa'] ?? $filter['pessoa_name'] ?? $filter['nmPessoa'] ?? ''));

        if ($personName !== '') {
            $query->whereHas('contaPagar.pessoa', fn ($sub) => $sub->where('name', 'like', '%' . $personName . '%'));
        }

        $description = trim((string) ($filter['descricao'] ?? $filter['historico'] ?? ''));

        if ($description !== '') {
            $query->where('descricao', 'like', '%' . $description . '%');
        }

        if (!empty($filter['dt_exercicio']) && str_contains((string) $filter['dt_exercicio'], ',')) {
            [$start, $end] = explode(',', (string) $filter['dt_exercicio'], 2);
            $column = in_array($filter['tp_exercicio'] ?? '', self::PERIOD_COLUMNS, true) ? $filter['tp_exercicio'] : 'dtBaixa';
            $query->whereBetween($column, [trim($start) . ' 00:00:00', trim($end) . ' 23:59:59']);
        }

        [$field, $direction] = array_pad(explode('-', (string) ($filter['ordem'] ?? 'id-desc'), 2), 2, 'desc');
        $query->orderBy(
            in_array($field, self::SORTABLE, true) ? $field : 'id',
            strtolower($direction) === 'asc' ? 'asc' : 'desc'
        );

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
            $items = $records instanceof \Illuminate\Contracts\Pagination\Paginator ? collect($records->items()) : $records;

            return ['registro' => $items->map(fn ($record) => [
                'label' => $record->contaPagar->pessoa->name ?? (string) $record->id,
                'value' => $record->id,
            ])->all()];
        }

        return ['registro' => $records];
    }
}
