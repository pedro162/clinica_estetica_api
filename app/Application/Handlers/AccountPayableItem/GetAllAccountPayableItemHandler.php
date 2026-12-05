<?php

namespace App\Application\Handlers\AccountPayableItem;

use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;
use Illuminate\Support\Collection;

class GetAllAccountPayableItemHandler
{
    private AccountPayableItemRepositoryInterface $repository;

    public function __construct(AccountPayableItemRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(array $data = []): ?Collection
    {
        return collect($this->repository->getAll($data)['registro'] ?? []);
    }
}
