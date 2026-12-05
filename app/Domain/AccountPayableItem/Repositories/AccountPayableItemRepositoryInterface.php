<?php

namespace App\Domain\AccountPayableItem\Repositories;

use App\ContaPagarItem;
use App\Domain\AccountPayableItem\Entities\AccountPayableItem;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemId;

interface AccountPayableItemRepositoryInterface
{
    public function save(AccountPayableItem $entity): ?ContaPagarItem;
    public function findById(AccountPayableItemId $id): ?ContaPagarItem;
    public function getAll(array $filter = []): ?array;
    public function update(AccountPayableItem $entity): void;
    public function delete(AccountPayableItemId $id): void;
}
