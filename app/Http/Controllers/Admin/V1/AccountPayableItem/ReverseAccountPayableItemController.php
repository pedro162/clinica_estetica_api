<?php

namespace App\Http\Controllers\Admin\V1\AccountPayableItem;

use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use App\Application\Services\AccountPayableItem\AccountPayableItemApplicationServiceInterface;
use App\Classes\ApiResponseClass;
use App\Http\Controllers\Admin\V1\Concerns\HandlesFinancialTransaction;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AccountPayableItem\ReverseAccountPayableItemRequest;
use Illuminate\Http\JsonResponse;

class ReverseAccountPayableItemController extends Controller
{
    use HandlesFinancialTransaction;

    public function __construct(protected AccountPayableItemApplicationServiceInterface $service)
    {
    }

    /**
     * Estorna o pagamento: o valor volta para o caixa e o pagamento fica em aberto.
     */
    public function __invoke(ReverseAccountPayableItemRequest $request, $id): JsonResponse
    {
        return $this->transaction(function () use ($request, $id) {
            $data = $request->validated();
            $data['id'] = (int) $id;
            $this->service->reverse(CreateAccountPayableItemCommand::build($data));

            return ApiResponseClass::sendRequest([], '', JsonResponse::HTTP_NO_CONTENT);
        });
    }
}
