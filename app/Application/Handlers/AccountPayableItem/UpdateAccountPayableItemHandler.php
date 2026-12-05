<?php

namespace App\Application\Handlers\AccountPayableItem;

use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\Domain\AccountPayableItem\Entities\AccountPayableItem;
use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;

class UpdateAccountPayableItemHandler
{
    private AccountPayableItemRepositoryInterface $repository;

    public function __construct(AccountPayableItemRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(CreateAccountPayableItemCommand $command): void
    {
        $this->repository->update(AccountPayableItem::buildEntity($command->getDataProperties()));
    }
}
