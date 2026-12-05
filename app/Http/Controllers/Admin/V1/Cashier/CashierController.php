<?php

namespace App\Http\Controllers\Admin\V1\Cashier;

use App\Application\Commands\Cashier\CreateCashierCommand;
use App\Application\Services\Cashier\CashierApplicationServiceInterface;
use App\Caixa;
use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Cashier\GetAllCashierRequest;
use App\Http\Requests\V1\Cashier\ShowCashierRequest;
use App\Http\Requests\V1\Cashier\StoreCashierRequest;
use App\Http\Requests\V1\Cashier\UpdateCashierRequest;
use App\Http\Resources\V1\Cashier\CashierResource;
use App\Http\Resources\V1\Cashier\GetAllCashierResource;

class CashierController extends Controller
{
    protected CashierApplicationServiceInterface $service;

    public function __construct(CashierApplicationServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(GetAllCashierRequest $request)
    {
        $data = $this->service->getAll($request->all());
        return ApiResponseClass::sendRequest(new GetAllCashierResource($data), '', 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\V1\Cashier\StoreCashierRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreCashierRequest $request)
    {
        $data = $this->service->store(CreateCashierCommand::build($request->validated()));
        return ApiResponseClass::sendRequest(new CashierResource($data), __('cashier.created'), 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \App\Http\Requests\V1\Cashier\ShowCashierRequest
     */
    public function show(ShowCashierRequest $request, $id)
    {
        $request->validated();
        $data = $this->service->findById(CreateCashierCommand::build(['id' => $id]));
        return ApiResponseClass::sendRequest(new CashierResource($data), '', 200);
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
     * @param  \App\Http\Requests\V1\Cashier\UpdateCashierRequest $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateCashierRequest $request, $id)
    {
        $data = $request->validated();
        $data['id'] = $id;
        $data = $this->service->update(CreateCashierCommand::build($data));
        return response()->noContent();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $caixa = Caixa::where('active', '=', 'yes')->where('id', '=', $id)->first();

        if (! $caixa) {
            return response()->json(['message' => __('cashier.not_found'), 'errors' => [__('cashier.not_found')]], 404);
        }

        // Um caixa com saldo não pode ser excluído: o valor precisa ser transferido antes.
        if (abs((float) $caixa->vrSaldo) > 0.001) {
            return response()->json([
                'message' => __('cashier.has_balance'),
                'errors' => [__('cashier.has_balance')],
            ], 400);
        }

        \DB::transaction(function () use ($caixa) {
            $caixa->update(['active' => 'no', 'user_update_id' => \Auth::User()->id]);
            $caixa->delete();
        });

        return response()->noContent();
    }
}
