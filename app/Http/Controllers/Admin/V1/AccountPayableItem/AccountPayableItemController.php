<?php

namespace App\Http\Controllers\Admin\V1\AccountPayableItem;

use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\Application\Services\AccountPayableItem\AccountPayableItemApplicationServiceInterface;
use App\Classes\ApiResponseClass;
use App\Exceptions\ContaPagarNotFoundException;
use App\Http\Controllers\Admin\V1\Concerns\HandlesFinancialTransaction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AccountPayableItem\GetAllAccountPayableItemRequest;
use App\Http\Requests\V1\AccountPayableItem\PayOffAccountPayableItemRequest;
use App\Http\Requests\V1\AccountPayableItem\StoreAccountPayableItemRequest;
use App\Http\Requests\V1\AccountPayableItem\UpdateAccountPayableItemRequest;
use App\Http\Resources\V1\AccountPayableItem\AccountPayableItemResource;
use App\Http\Resources\V1\AccountPayableItem\GetAllAccountPayableItemResource;
use Illuminate\Http\JsonResponse;

class AccountPayableItemController extends Controller
{
    use HandlesFinancialTransaction;

    public function __construct(protected AccountPayableItemApplicationServiceInterface $service)
    {
    }

    public function index(GetAllAccountPayableItemRequest $request): JsonResponse
    {
        return ApiResponseClass::sendRequest(
            new GetAllAccountPayableItemResource($this->service->getAll($request->validated() + $request->all())),
            '',
            JsonResponse::HTTP_OK
        );
    }

    /**
     * Programa um pagamento (em aberto) para o contas a pagar.
     */
    public function store(StoreAccountPayableItemRequest $request): JsonResponse
    {
        return $this->transaction(function () use ($request) {
            $data = $this->service->store(CreateAccountPayableItemCommand::build($request->validated()));

            return ApiResponseClass::sendRequest(
                new AccountPayableItemResource($data),
                __('account_payable_item.created'),
                JsonResponse::HTTP_CREATED
            );
        });
    }

    public function show($id): JsonResponse
    {
        return $this->transaction(function () use ($id) {
            $data = $this->service->findById(CreateAccountPayableItemCommand::build(['id' => (int) $id]));

            if (!$data) {
                throw new ContaPagarNotFoundException(__('account_payable_item.not_found'));
            }

            return ApiResponseClass::sendRequest(new AccountPayableItemResource($data), '', JsonResponse::HTTP_OK);
        });
    }

    public function update(UpdateAccountPayableItemRequest $request, $id): JsonResponse
    {
        return $this->transaction(function () use ($request, $id) {
            $data = $request->validated();
            $data['id'] = (int) $id;
            $this->service->update(CreateAccountPayableItemCommand::build($data));

            return ApiResponseClass::sendRequest([], '', JsonResponse::HTTP_NO_CONTENT);
        });
    }

    /**
     * Baixa integral do pagamento no caixa informado.
     */
    public function baixar(PayOffAccountPayableItemRequest $request, $id): JsonResponse
    {
        return $this->transaction(function () use ($request, $id) {
            $data = $this->service->payOff((int) $id, $request->validated());

            return ApiResponseClass::sendRequest(
                new AccountPayableItemResource($data),
                __('account_payable_item.paid_off'),
                JsonResponse::HTTP_OK
            );
        });
    }

    public function destroy($id): JsonResponse
    {
        return $this->transaction(function () use ($id) {
            $this->service->destroy(CreateAccountPayableItemCommand::build(['id' => (int) $id]));

            return ApiResponseClass::sendRequest([], '', JsonResponse::HTTP_NO_CONTENT);
        });
    }
}
