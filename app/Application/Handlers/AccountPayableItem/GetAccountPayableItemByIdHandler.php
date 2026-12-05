<?php

namespace App\Application\Handlers\AccountPayableItem;

use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\ContaPagarItem;
use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemId;

class GetAccountPayableItemByIdHandler
{
    private AccountPayableItemRepositoryInterface $repository;

    public function __construct(AccountPayableItemRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function handler(CreateAccountPayableItemCommand $command): ?ContaPagarItem
    {
        return $this->repository->findById(new AccountPayableItemId((string) $command->getId()));
    }
}
