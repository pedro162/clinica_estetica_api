<?php

namespace App\Application\Handlers\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\ContaPagar;
use App\Domain\AccountPayable\Entities\AccountPayable;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;

class CreateAccountPayableHandler
{
    private AccountPayableRepositoryInterface $repository;

    public function __construct(AccountPayableRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(CreateAccountPayableCommand $command): ?ContaPagar
    {
        return $this->repository->save(AccountPayable::buildEntity($command->getDataProperties()));
    }
}
