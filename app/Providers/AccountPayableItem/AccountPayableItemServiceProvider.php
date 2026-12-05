<?php

namespace App\Providers\AccountPayableItem;

use App\Application\Services\AccountPayableItem\AccountPayableItemApplicationService;
use App\Application\Services\AccountPayableItem\AccountPayableItemApplicationServiceInterface;
use App\Domain\AccountPayableItem\Repositories\AccountPayableItemRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\AccountPayableItem\AccountPayableItemRepository;
use Illuminate\Support\ServiceProvider;

class AccountPayableItemServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(AccountPayableItemRepositoryInterface::class, AccountPayableItemRepository::class);
        $this->app->bind(AccountPayableItemApplicationServiceInterface::class, AccountPayableItemApplicationService::class);
    }
}
