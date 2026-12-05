<?php

namespace App\Domain\AccountPayable\Repositories;

use App\ContaPagar;
use App\Domain\AccountPayable\Entities\AccountPayable;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;

interface AccountPayableRepositoryInterface
{
    public function save(AccountPayable $entity): ?ContaPagar;
    public function findById(AccountPayableId $id): ?ContaPagar;
    public function getAll(array $filter = []): ?array;
    public function update(AccountPayable $entity): void;
    public function delete(AccountPayableId $id): void;

    /**
     * Soma (principal) dos pagamentos programados (em aberto) do contas a pagar.
     */
    public function sumOpenNetAmounts(AccountPayableId $id): float;
}
