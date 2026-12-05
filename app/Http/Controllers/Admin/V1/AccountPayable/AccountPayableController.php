<?php

namespace App\Http\Controllers\Admin\V1\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Application\Services\AccountPayable\AccountPayableApplicationServiceInterface;
use App\Classes\ApiResponseClass;
use App\Exceptions\ContaPagarNotFoundException;
use App\Http\Controllers\Admin\V1\Concerns\HandlesFinancialTransaction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AccountPayable\GetAllAccountPayableRequest;
use App\Http\Requests\V1\AccountPayable\PayOffAccountPayableRequest;
use App\Http\Requests\V1\AccountPayable\StoreAccountPayableRequest;
use App\Http\Requests\V1\AccountPayable\UpdateAccountPayableRequest;
use App\Http\Resources\V1\AccountPayable\AccountPayableResource;
use App\Http\Resources\V1\AccountPayable\GetAllAccountPayableResource;
use Illuminate\Http\JsonResponse;

class AccountPayableController extends Controller
{
    use HandlesFinancialTransaction;

    public function __construct(protected AccountPayableApplicationServiceInterface $service)
    {
    }

    /**
     * Listagem com filtros (status, vencido, categoria, período, credor...).
     */
    public function index(GetAllAccountPayableRequest $request): JsonResponse
    {
        return ApiResponseClass::sendRequest(
            new GetAllAccountPayableResource($this->service->getAll($request->validated() + $request->all())),
            '',
            JsonResponse::HTTP_OK
        );
    }

    /**
     * Lança o contas a pagar (uma linha por parcela do plano de pagamento).
     */
    public function store(StoreAccountPayableRequest $request): JsonResponse
    {
        return $this->transaction(function () use ($request) {
            $data = $this->service->store(CreateAccountPayableCommand::build($request->validated()));

            return ApiResponseClass::sendRequest(
                new GetAllAccountPayableResource($data),
                __('account_payable.created'),
                JsonResponse::HTTP_CREATED
            );
        });
    }

    public function show($id): JsonResponse
    {
        return $this->transaction(function () use ($id) {
            $data = $this->service->findById(CreateAccountPayableCommand::build(['id' => (int) $id]));

            if (!$data) {
                throw new ContaPagarNotFoundException(__('account_payable.not_found'));
            }

            return ApiResponseClass::sendRequest(new AccountPayableResource($data), '', JsonResponse::HTTP_OK);
        });
    }

    public function update(UpdateAccountPayableRequest $request, $id): JsonResponse
    {
        return $this->transaction(function () use ($request, $id) {
            $data = $request->validated();
            $data['id'] = (int) $id;
            $this->service->update(CreateAccountPayableCommand::build($data));

            return ApiResponseClass::sendRequest([], '', JsonResponse::HTTP_NO_CONTENT);
        });
    }

    /**
     * Pagamento total ou parcial (saída do caixa informado).
     */
    public function payOff(PayOffAccountPayableRequest $request, $id): JsonResponse
    {
        return $this->transaction(function () use ($request, $id) {
            $data = $this->service->payOff(
                CreateAccountPayableCommand::build(['id' => (int) $id]),
                $request->validated()
            );

            return ApiResponseClass::sendRequest(
                new AccountPayableResource($data),
                __('account_payable.paid_off'),
                JsonResponse::HTTP_OK
            );
        });
    }

    /**
     * Exclui o contas a pagar sem pagamentos (e os pagamentos programados).
     */
    public function destroy($id): JsonResponse
    {
        return $this->transaction(function () use ($id) {
            $this->service->destroy(CreateAccountPayableCommand::build(['id' => (int) $id]));

            return ApiResponseClass::sendRequest([], '', JsonResponse::HTTP_NO_CONTENT);
        });
    }
}
