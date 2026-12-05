<?php

namespace App\Application\Handlers\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\ContaPagar;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;
use App\Domain\AccountPayable\ValueObjects\AccountPayableId;

class GetAccountPayableByIdHandler
{
    private AccountPayableRepositoryInterface $repository;

    public function __construct(AccountPayableRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(CreateAccountPayableCommand $command): ?ContaPagar
    {
        return $this->repository->findById(new AccountPayableId((string) $command->getId()));
    }
}
