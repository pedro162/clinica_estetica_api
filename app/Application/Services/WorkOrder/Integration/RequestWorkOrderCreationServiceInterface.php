<?php

declare(strict_types=1);

namespace App\Application\Services\WorkOrder\Integration;

use App\Application\Commands\WorkOrder\RequestWorkOrderCreationCommand;
use App\WorkOrderRequest;

interface RequestWorkOrderCreationServiceInterface
{
    public function execute(
        RequestWorkOrderCreationCommand $command
    ): WorkOrderRequest;
}
