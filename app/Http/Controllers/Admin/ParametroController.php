<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ParametroException;
use App\Helpers\ParametroHelper;
use App\Http\Controllers\Controller;
use App\Parametro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ParametroController extends Controller
{
    public function json(Request $request)
    {
        try {
            \DB::beginTransaction();

            $data = $request->all();
            $objParameter = new ParametroHelper();
            $registro = $objParameter->json($data);

            \DB::commit();

            return response()->json(['mensagem' => $registro, 'class' => 'sucess'], 201);
        } catch (ParametroException $e) {
            \DB::rollback();

            return response()->json(['mensagem' => $e->getMessage(), 'class' => 'warning'], 400);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage(), 'class' => 'warning'], 400);
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $this->validaRequest($request);

            \DB::beginTransaction();

            $registro = Parametro::create([
                'name' => $request->input('name'),
                'type' => $request->input('type'),
                'active' => 'yes',
                'user_id' => \Auth::User()->id,
                'tenant_id' => \Auth::User()->tenant_id,
            ]);

            \DB::commit();

            if ($registro) {
                return response()->json(['mensagem' => $registro, 'class' => 'sucess'], 200);
            } else {
                throw new ParametroException(__('messages.create_error'));
            }
        } catch (ParametroException $e) {
            \DB::rollback();
            return response()->json(['errors' => ['error' => $e->getMessage()]], 400);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['errors' => ['error' => __('messages.server_error_message', ['message' => $e->getMessage()])]], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function info(Request $request, $id)
    {
        $registro = Parametro::where('active', '=', 'yes')->where('id', '=', $id)->first();

        if (! $registro) {
            return response()->json(['mensagem' => __('messages.record_not_found'), 'class' => 'warning'], 404);
        }

        return response()->json(['mensagem' => $registro, 'class' => 'sucess'], 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        try {
            $this->validaRequest($request);

            \DB::beginTransaction();

            $registro = Parametro::where('active', '=', 'yes')->where('id', '=', $id)->first();

            if (! $registro) {
                throw new ParametroException(__('messages.record_not_found'));
            }

            $registro->update([
                'name' => $request->input('name'),
                'type' => $request->input('type'),
                'user_update_id' => \Auth::User()->id,
            ]);

            \DB::commit();

            return response()->json(['mensagem' => [], 'class' => 'sucess'], 200);
        } catch (ParametroException $th) {
            \DB::rollback();

            return response()->json(['mensagem' => $th->getMessage(), 'class' => 'warning'], 400);
        } catch (\Exception $th) {
            \DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error'), 'class' => 'warning'], 500);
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
        try {
            \DB::beginTransaction();

            $registro = Parametro::where('active', '=', 'yes')->where('id', '=', $id)->first();

            if (! $registro) {
                throw new ParametroException(__('messages.record_not_found'));
            }

            $registro->update([
                'user_update_id' => \Auth::User()->id,
                'active' => 'no',
            ]);
            $registro->delete();

            \DB::commit();

            return response()->json(['mensagem' => [], 'class' => 'sucess'], 200);
        } catch (ParametroException $th) {
            \DB::rollback();

            return response()->json(['mensagem' => $th->getMessage(), 'class' => 'warning'], 400);
        } catch (\Exception $th) {
            \DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error'), 'class' => 'warning'], 500);
        }
    }

    protected function validaRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255|min:2',
            'type' => 'required',
            'vrMin' => 'required|numeric|min:0',
            'vrMax' => 'required|numeric|min:0|gte:vrMin',
        ], [
            'name.required' => __('messages.description_required'),
            'name.max' => __('messages.description_max'),
            'name.min' => __('messages.description_min'),
            'type.required' => __('messages.type_required'),
            'vrMin.min' => __('parameter.min_negative'),
            'vrMax.min' => __('parameter.max_negative'),
            'vrMax.gte' => __('parameter.max_less_than_min'),
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $msg = '';
            foreach ($errors->all() as $mensagem) {
                $msg .= $mensagem . '<br/>';
            }

            throw new ParametroException($msg);
        }

        return true;
    }
}
