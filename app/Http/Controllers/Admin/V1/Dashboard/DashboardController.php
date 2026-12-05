<?php

namespace App\Http\Controllers\Admin\V1\Dashboard;

use App\Application\Services\Dashboard\DashboardApplicationServiceInterface;
use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Dashboard\DashboardRequest;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(protected DashboardApplicationServiceInterface $service)
    {
    }

    /**
     * Indicadores do painel para o período (padrão: mês atual) e filial informados.
     */
    public function __invoke(DashboardRequest $request): JsonResponse
    {
        return ApiResponseClass::sendRequest(
            $this->service->indicators(array_filter($request->validated(), fn ($value) => $value !== null && $value !== '')),
            '',
            JsonResponse::HTTP_OK
        );
    }
}
