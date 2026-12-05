<?php

namespace App\Http\Controllers\Admin\V1\AccountReceivableItem;

use App\Application\Commands\AccountReceivableItem\CreateAccountReceivableItemCommand;
use App\Application\Services\AccountReceivableItem\AccountReceivableItemApplicationServiceInterface;
use App\Classes\ApiResponseClass;
use App\ContaReceberItem;
use App\Exceptions\CobrancaReceberException;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AccountReceivableItem\GetAllAccountReceivableItemRequest;
use App\Http\Requests\V1\AccountReceivableItem\PayOffAccountReceivableItemRequest;
use App\Http\Requests\V1\AccountReceivableItem\ShowAccountReceivableItemRequest;
use App\Http\Requests\V1\AccountReceivableItem\StoreAccountReceivableItemRequest;
use App\Http\Requests\V1\AccountReceivableItem\UpdateAccountReceivableItemRequest;
use App\Http\Resources\V1\AccountReceivableItem\AccountReceivableItemResource;
use App\Http\Resources\V1\AccountReceivableItem\GetAllAccountReceivableItemResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AccountReceivableItemController extends Controller
{
    protected AccountReceivableItemApplicationServiceInterface $service;

    public function __construct(AccountReceivableItemApplicationServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(GetAllAccountReceivableItemRequest $request)
    {
        $data = $this->service->getAll($request->all());
        return ApiResponseClass::sendRequest(new GetAllAccountReceivableItemResource($data), '', 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\V1\AccountReceivableItem\StoreAccountReceivableItemRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreAccountReceivableItemRequest $request)
    {
        try {
            DB::beginTransaction();
            $data = $this->service->store(CreateAccountReceivableItemCommand::build(
                $request->validated()
            ));
            DB::commit();

            return ApiResponseClass::sendRequest(
                new AccountReceivableItemResource($data),
                __('account_receivable_item.created'),
                201
            );
        } catch (CobrancaReceberException $e) {
            DB::rollBack();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            DB::rollBack();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @param  \App\Http\Requests\V1\AccountReceivableItem\ShowAccountReceivableItemRequest  $request
     */
    public function show(ShowAccountReceivableItemRequest $request, $id)
    {
        $request->validated();
        $data = $this->service->findById(CreateAccountReceivableItemCommand::build(['id' => $id]));
        return ApiResponseClass::sendRequest(new AccountReceivableItemResource($data), '', 200);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\V1\AccountReceivableItem\UpdateAccountReceivableItemRequest $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateAccountReceivableItemRequest $request, $id)
    {
        $data = $request->validated();
        $data['id'] = $id;
        $data = $this->service->update(CreateAccountReceivableItemCommand::build($data));
        return response()->noContent();
    }

    /**
     * Baixa integral da parcela no caixa informado.
     *
     * @param  \App\Http\Requests\V1\AccountReceivableItem\PayOffAccountReceivableItemRequest $request
     * @param  int  $id
     */
    public function baixar(PayOffAccountReceivableItemRequest $request, $id, $idAssistente = 0): JsonResponse
    {
        try {
            DB::beginTransaction();
            $data = $this->service->payOff((int) $id, $request->validated());
            DB::commit();

            return ApiResponseClass::sendRequest(
                new AccountReceivableItemResource($data),
                __('account_receivable_item.paid_off'),
                JsonResponse::HTTP_OK
            );
        } catch (CobrancaReceberException $e) {
            DB::rollBack();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            DB::rollBack();
            ApiResponseClass::throw($e, $e->getMessage(), JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $registro = ContaReceberItem::where('active', '=', 'yes')->where('id', '=', $id)->first();

        if (! $registro) {
            return response()->json(['message' => __('account_receivable_item.not_found'), 'errors' => [__('account_receivable_item.not_found')]], 404);
        }

        // Parcela paga precisa ser estornada antes (o estorno devolve o valor do caixa).
        if ($registro->status != 'aberto') {
            return response()->json(['message' => __('account_receivable_item.not_open_cannot_delete'), 'errors' => [__('account_receivable_item.not_open_cannot_delete')]], 400);
        }

        DB::transaction(function () use ($registro) {
            $registro->update(['active' => 'no', 'user_update_id' => \Auth::User()->id]);
            $registro->delete();
        });

        return response()->noContent();
    }
}
