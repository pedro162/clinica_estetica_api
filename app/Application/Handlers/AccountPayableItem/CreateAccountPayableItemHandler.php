<?php

namespace App\Application\Handlers\AccountPayableItem;

use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\ContaPagarItem;
use App\Domain\AccountPayableItem\Entities\AccountPayableItem;
use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;

class CreateAccountPayableItemHandler
{
    private AccountPayableItemRepositoryInterface $repository;

    public function __construct(AccountPayableItemRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(CreateAccountPayableItemCommand $command): ?ContaPagarItem
    {
        return $this->repository->save(AccountPayableItem::buildEntity($command->getDataProperties()));
    }
}
