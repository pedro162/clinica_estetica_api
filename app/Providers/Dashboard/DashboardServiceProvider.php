<?php

namespace App\Providers\Dashboard;

use App\Application\Services\Dashboard\DashboardApplicationService;
use App\Application\Services\Dashboard\DashboardApplicationServiceInterface;
use App\Domain\Dashboard\Repositories\DashboardRepositoryInterface;
use App\Infrastructure\Persistence\QueryBuilder\Dashboard\DashboardRepository;
use Illuminate\Support\ServiceProvider;

class DashboardServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(DashboardRepositoryInterface::class, DashboardRepository::class);
        $this->app->bind(DashboardApplicationServiceInterface::class, DashboardApplicationService::class);
    }
}
