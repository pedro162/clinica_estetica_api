<?php

namespace App\Application\Handlers\AccountPayable;

use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;
use Illuminate\Support\Collection;

class GetAllAccountPayableHandler
{
    private AccountPayableRepositoryInterface $repository;

    public function __construct(AccountPayableRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(array $data = []): ?Collection
    {
        return collect($this->repository->getAll($data)['registro'] ?? []);
    }
}
