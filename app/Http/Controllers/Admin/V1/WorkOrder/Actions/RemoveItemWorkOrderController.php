<?php

namespace App\Http\Controllers\Admin\V1\WorkOrder\Actions;

use App\Application\Services\WorkOrder\WorkOrderApplicationServiceInterface;
use App\Classes\ApiResponseClass;
use App\Exceptions\CobrancaReceberException;
use App\Exceptions\OrdemServicoException;
use App\Exceptions\ServicoException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RemoveItemWorkOrderController extends Controller
{
    public function __construct(
        protected WorkOrderApplicationServiceInterface $service
    ) {
    }

    public function __invoke($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $result = $this->service->removeItem($id);

            DB::commit();

            return ApiResponseClass::sendRequest($result, __('work_order.item_removed'), JsonResponse::HTTP_OK);
        } catch (ServicoException | OrdemServicoException | CobrancaReceberException $e) {
            DB::rollback();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            DB::rollback();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
