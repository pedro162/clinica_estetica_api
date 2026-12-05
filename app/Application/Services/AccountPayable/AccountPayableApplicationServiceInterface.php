<?php

namespace App\Application\Services\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\ContaPagar;
use Illuminate\Support\Collection;

interface AccountPayableApplicationServiceInterface
{
    public function store(CreateAccountPayableCommand $command): Collection;

    public function findById(CreateAccountPayableCommand $command): ?ContaPagar;

    public function update(CreateAccountPayableCommand $command): void;

    public function payOff(CreateAccountPayableCommand $command, array $data = []): ContaPagar;

    public function destroy(CreateAccountPayableCommand $command): void;

    public function getAll(array $data = []): ?Collection;
}
