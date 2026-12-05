<?php

namespace App\Application\Services\Dashboard;

interface DashboardApplicationServiceInterface
{
    /**
     * @param array{dt_inicio?: string, dt_fim?: string, filial_id?: int|string} $filters
     */
    public function indicators(array $filters = []): array;
}
