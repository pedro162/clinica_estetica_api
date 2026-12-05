<?php

namespace App\Application\Services\AccountReceivableItem;

use App\Application\Commands\AccountReceivableItem\CreateAccountReceivableItemCommand;
use App\ContaReceberItem;
use Illuminate\Support\Collection;

interface AccountReceivableItemApplicationServiceInterface
{
    public function store(
        CreateAccountReceivableItemCommand $command
    ): ?Collection;

    public function findById(
        CreateAccountReceivableItemCommand $command
    ): ?ContaReceberItem;

    public function update(
        CreateAccountReceivableItemCommand $command
    ): void;

    public function getAll(array $data = []): ?Collection;

    public function payOff(int $id, array $data): ?ContaReceberItem;

    public function reverse(
        CreateAccountReceivableItemCommand $command
    ): ?ContaReceberItem;
}
