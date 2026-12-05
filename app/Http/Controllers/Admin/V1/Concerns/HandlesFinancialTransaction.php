<?php

namespace App\Http\Controllers\Admin\V1\Concerns;

use App\Classes\ApiResponseClass;
use App\Exceptions\ContaPagarException;
use App\Exceptions\ContaPagarNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Executa a operação em transação e traduz as exceções em respostas da API:
 * não encontrado (404), regra de negócio (400) e erro inesperado (500, sem detalhes internos).
 */
trait HandlesFinancialTransaction
{
    protected function transaction(\Closure $callback): JsonResponse
    {
        try {
            DB::beginTransaction();
            $response = $callback();
            DB::commit();

            return $response;
        } catch (ContaPagarNotFoundException $e) {
            DB::rollBack();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_NOT_FOUND);
        } catch (ContaPagarException $e) {
            DB::rollBack();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            ApiResponseClass::throw($e, __('messages.operation_error'), JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
