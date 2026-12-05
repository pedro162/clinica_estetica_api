<?php

namespace App\Application\Services\AccountPayableItem;

use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\ContaPagarItem;
use Illuminate\Support\Collection;

interface AccountPayableItemApplicationServiceInterface
{
    public function store(CreateAccountPayableItemCommand $command): ContaPagarItem;

    public function findById(CreateAccountPayableItemCommand $command): ?ContaPagarItem;

    public function update(CreateAccountPayableItemCommand $command): void;

    public function payOff(int $id, array $data): ContaPagarItem;

    public function reverse(CreateAccountPayableItemCommand $command): ContaPagarItem;

    public function destroy(CreateAccountPayableItemCommand $command): void;

    public function getAll(array $data = []): ?Collection;
}
