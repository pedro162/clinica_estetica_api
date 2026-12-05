<?php

namespace App\Application\Handlers\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Domain\AccountPayable\Entities\AccountPayable;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;

class UpdateAccountPayableHandler
{
    private AccountPayableRepositoryInterface $repository;

    public function __construct(AccountPayableRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(CreateAccountPayableCommand $command): void
    {
        $this->repository->update(AccountPayable::buildEntity($command->getDataProperties()));
    }
}
