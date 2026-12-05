<?php

namespace App\Providers\AccountPayable;

use App\Application\Services\AccountPayable\AccountPayableApplicationService;
use App\Application\Services\AccountPayable\AccountPayableApplicationServiceInterface;
use App\Domain\AccountPayable\Repositories\AccountPayableRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\AccountPayable\AccountPayableRepository;
use Illuminate\Support\ServiceProvider;

class AccountPayableServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(AccountPayableRepositoryInterface::class, AccountPayableRepository::class);
        $this->app->bind(AccountPayableApplicationServiceInterface::class, AccountPayableApplicationService::class);
    }
}
