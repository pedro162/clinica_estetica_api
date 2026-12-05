<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ServicoItemException;
use App\Http\Controllers\Controller;
use App\OrdemServico;
use App\Servico;
use App\ServicoItem;
use App\Utilitarios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServicoItemController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request, $idAssistente)
    {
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
            $this->validaAddItemRequest($request);

            \DB::beginTransaction();

            $dados = $request->all();

            $id             = $id ?? $dados['id'];
            $callBack       = $dados['callBack'] ?? '';
            $idAssistente   = $idAssistente ?? $dados['idAssistente'] ?? '';
            $idServico      = $dados['servico_id'] ?? 0;
            $erros          = [];
            $vrItem         = $dados['vrItem']          ?? 0;
            $vrItemBruto    = $dados['vrItemBruto']     ?? 0;
            $qtd            = $dados['qtd']             ?? 0;
            $pct_desconto   = $dados['pct_desconto']    ?? 0;
            $vrDesconto     = 0;
            $vrAcrecimos    = 0;
            $pctAcrecimos   = 0;

            if ((!isset($id)) || ($id <= 0)) {
                throw new OrdemServicoException(__('work_order.invalid_work_order_parameter'));
            }

            $registro = OrdemServico::where('active', '=', 'yes')->where('id', '=', $id)->first();

            /* $dadosRequest = [];
            $dadosRequest['name']                   = $dados['name'];
            $dadosRequest['descricao']              = $dados['descricao']       ?? null;
            $dadosRequest['vrServico']              = $dados['vrServico']       ?? null;
            $dadosRequest['user_update_id']         = \Auth::User()->id;
            $registro->update($dadosRequest); */


            if (! $registro) {
                throw new OrdemServicoException(__('messages.record_not_found'));
            }

            $servico = Servico::where('active', '=', 'yes')->where('id', '=', $idServico)->first();
            if (! $servico) {
                throw new OrdemServicoException(__('service.not_found'));
            }

            if (! ($servico->vrServico > 0)) {
                throw new OrdemServicoException(__('work_order.service_without_price', ['id' => $servico->id]));
            }

            //---pegar todas as configurações da tela do usuário
            //--- O valor do item e odesconto devem vir da tela do vendedor
            //--- Se o valor do item for maior que o valor de tabela, fazer o valor do item como valor de tabela

            /*  if($vrItem  < $servico->vrServico){
                 $vrDesconto = $servico->vrServico - $vrItem;
                 if(! ($vrDesconto > 0.01)){
                     $vrDesconto     = 0;
                     $pct_desconto   = 0;
                     $vrItem         = $servico->vrServico;
                 }
             }

             if($servico->vrServico < $vrItem){

                 $vrAcres        = $vrItem - $servico->vrServico;
                 if(! ($vrAcres > 0.01)){
                     $vrAcrecimos    = 0;
                     $pctAcrecimos   = 0;
                 }else{

                     $pctAcrecimos   = ($vrAcres / $servico->vrServico);
                     $vrAcrecimos    = $servico->vrServico * $pctAcrecimos;
                     $pctAcrecimos   = $pctAcrecimos * 100;
                 }

             }
              */

            $vrItem         = Utilitarios::removeMaskMoney($vrItem);
            $vrItemBruto    = Utilitarios::removeMaskMoney($vrItemBruto);
            $pct_desconto   = Utilitarios::removeMaskMoney($pct_desconto);
            if ($pct_desconto > 100) {
                $pct_desconto = 100;
            } elseif ($pct_desconto < 0) {
                $pct_desconto = 0;
            }

            $vrDesconto     = $vrItemBruto * ($pct_desconto / 100);
            $dadosRequest   = [];

            $dadosRequest['qtd']                = $qtd;
            $dadosRequest['servico_id']         = $servico->id;
            $dadosRequest['vrItemBruto']        = $vrItemBruto;
            $dadosRequest['vrItem']             = $vrItem;
            $dadosRequest['vrTotal']            = $vrItemBruto * $qtd;
            $dadosRequest['ordem_servico_id']   = $registro->id;
            $dadosRequest['pct_acrescimo']      = $pctAcrecimos;
            $dadosRequest['vr_acrescimo']       = $vrAcrecimos;
            $dadosRequest['pct_desconto']       = $pct_desconto;
            $dadosRequest['vr_desconto']        = $vrDesconto;//--- Valor de desconto unitário
            $dadosRequest['vr_final']           = $dadosRequest['vrItem'] * $dadosRequest['qtd'];
            $dadosRequest['user_id']            = \Auth::User()->id;//trocar pelo id do usuario logado
            $dadosRequest['active']             = 'yes';

            $servicoItem = ServicoItem::create($dadosRequest);

            //---Recalcula a ordem de serviço
            $registro = $this->recalcularOrdemServico($registro->id);


            \DB::commit();
            return response()->json(['mensagem' => $registro, 'class' => 'success'], 200);
        } catch (OrdemServicoException $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Error $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 500);
        }
    }



    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $id, $idAssistente)
    {
    }


    public function info(Request $request, $id)
    {

        try {
            $dados = $request->all();
            $id = $id ?? $dados['id'];
            $callBack = $dados['callBack'] ?? '';
            if ($id <= 0) {
                throw new ServicoItemException(__('messages.invalid_parameter'));
            }

            \DB::beginTransaction();

            $registro = ServicoItem::where('active', '=', 'yes')
            ->where('id', '=', $id)->first();

            $registro->servico;
            //$servico = $registro->servico;

            //$registro->servico = $servico;

            if ($registro == null) {
                throw new ServicoItemException(__('messages.record_not_found'));
            }

            \DB::commit();

            return response()->json(['mensagem' => $registro, 'class' => 'success'], 200);
        } catch (ServicoItemException $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Error $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 500);
        }
    }



    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, $id, $idAssistente)
    {
        try {
            $dadosRequest = $request->all();

            $callBack = $dadosRequest['callBack'] ?? '';
            $idAssistente =  $idAssistente ?? $dadosRequest['idAssistente'] ?? '';
            if (! isset($id)) {
                $id = isset($dadosRequest['id']) ? $dadosRequest['id'] : 0;
            }

            if ($id <= 0) {
            }
        } catch (\Exception $e) {
            //\Session::flash('mensagem', ['msg'=>'Ocorreum um erro no servidor: '.$e->getMessage(), 'class'=>'alert alert-warning']);
            //return redirect()->back();
        }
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

            $dados = $request->all();

            $id             = $id ?? $dados['id'];
            $callBack       = $dados['callBack'] ?? '';
            $idAssistente   =  $idAssistente ?? $dados['idAssistente'] ?? '';

            if ((!isset($id)) || ($id <= 0)) {
                return response()->json(['errors' => ['error' => __('messages.invalid_parameter')]], 400);
            }

            $registro = ServicoItem::where('active', '=', 'yes')->where('id', '=', $id)->first();

            $dadosRequest = [];
            $dadosRequest['user_update_id']         = \Auth::User()->id;
            $registro->update($dadosRequest);


            if (! $registro) {
                throw new ServicoItemException(__('messages.record_not_found'));
            }


            \DB::commit();
            return response()->json(['mensagem' => $registro, 'class' => 'success'], 200);
        } catch (ServicoItemException $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Error $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 500);
        }
    }



    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function recalcularOrdemServico($id)
    {


        if ((!isset($id)) || ($id <= 0)) {
            throw new ServicoItemException(__('messages.invalid_parameter'));
        }

        $registro = OrdemServico::where('active', '=', 'yes')->where('id', '=', $id)->first();
        if (! $registro) {
            throw new ServicoItemException(__('work_order.work_order_not_found'));
        }

        $servicosArr = $registro->item()->where('active', '=', 'yes')->get();
        if (! $servicosArr) {
            throw new ServicoItemException(__('work_order.services_not_found'));
        }
        $vrTotSevicos       = 0;
        $vrTotDesconto      = 0;
        $vrTotServicoFinal  = 0;

        foreach ($servicosArr as $item) {
            $vrTotSevicos       += $item->vrTotal;
            $vrTotDesconto      += $item->vr_desconto;
            $vrTotServicoFinal  += $item->vr_final;
        }


        // vr_desconto do item é unitário: o desconto total da OS é o bruto menos o final.
        $vrTotDesconto = max(0, $vrTotSevicos - $vrTotServicoFinal);

        $dadosRequest = [];
        $dadosRequest['vrTotal']          = $vrTotSevicos;
        $dadosRequest['vr_final']         = $vrTotServicoFinal;
        $dadosRequest['vr_desconto']      = $vrTotDesconto;
        $dadosRequest['pct_desconto']     = $vrTotSevicos > 0 ? ($vrTotDesconto / $vrTotSevicos) * 100 : 0;
        $dadosRequest['pct_acrescimo']    = 0;
        $dadosRequest['vr_acrescimo']     = 0;
        $dadosRequest['user_update_id']         = \Auth::User()->id;
        $registro->update($dadosRequest);


        if (! $registro) {
            throw new ServicoItemException(__('messages.record_not_found'));
        }

        return $registro;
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

            if ($id <= 0) {
                throw new ServicoItemException(__('messages.invalid_parameter'));
            }

            $registro = ServicoItem::where('active', '=', 'yes')
            ->where('id', '=', $id)->first();

            if (! $registro) {
                throw new ServicoItemException(__('work_order.item_not_found'));
            }

            $ordem = $registro->ordem;
            if (! $ordem) {
                throw new ServicoItemException(__('work_order.work_order_not_found'));
            }

            if (trim($ordem->is_faturado) == 'yes') {
                throw new ServicoItemException(__('work_order.work_order_already_invoiced', ['id' => $ordem->id]));
            }

            if (! in_array($ordem->status, ['aberto'])) {
                throw new ServicoItemException(__('work_order.work_order_status_not_modifiable', ['id' => $ordem->id, 'status' => $ordem->status]));
            }

            $response = $registro->update(['active' => 'no']);

            if (! $response) {
                throw new ServicoItemException(__('messages.delete_error'));
            }
            $registro = $registro->delete();
            $this->recalcularOrdemServico($ordem->id);

            \DB::commit();
            return response()->json(['mensagem' => __('messages.record_deleted'), 'class' => 'success'], 200);
        } catch (ServicoItemException $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Error $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 404);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['mensagem' => $e->getMessage() . ' ' . $e->getLine() . ' ' . $e->getFile() ], 500);
        }
    }

    public function head(Request $request)
    {
    }


    /**
     * Return a listing of the resource in json.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function json(Request $request)
    {
        try {
            //$this->validaRequest($request);

            \DB::beginTransaction();

            $consulta = $request->all();
            //dd($consulta);

            $parse = [

            ];

            $registro = \DB::table('servico_items as osi')->join('ordem_servicos as os', function ($join) {

                $join->on('osi.ordem_servico_id', '=', 'os.id');
            })->join('servicos as sr', function ($join) {

                $join->on('osi.servico_id', '=', 'sr.id');
            });

            $campos =  null;
            if (is_array($consulta) && count($consulta) > 0) {
                foreach ($consulta as $key => $val) {
                    switch (trim($key)) {
                        case 'id':
                            if (is_string($val)) {
                                if ($val[0] == ',') {
                                    $val = substr($val, 1);
                                }
                                if ($val[strlen($val) - 1] == ',') {
                                    $val = substr($val, 0, -1);
                                }
                                $val = explode(',', $val);

                                $registro->whereIn('os.id', $val);
                            }
                            break;
                        case 'nome_servico':
                            if (is_string($val)) {
                                if ($val[0] == ',') {
                                    $val = substr($val, 1);
                                }
                                if ($val[strlen($val) - 1] == ',') {
                                    $val = substr($val, 0, -1);
                                }

                                $registro->where('osi.name', 'like', '%' . $val . '%');
                            }
                            break;
                        case 'limite':
                            $val = (int) $val;
                            if (is_integer($val) && $val > 0) {
                                $registro->limit($val);
                            }
                            break;
                        case 'ordem':
                            if ($val[0] == ',') {
                                $val = substr($val, 1);
                            }
                            if ($val[strlen($val) - 1] == ',') {
                                $val = substr($val, 0, -1);
                            }

                            $val = explode(',', $val);
                            for ($i = 0; !($i == count($val)); $i++) {
                                $atual = explode('-', $val[$i]);
                                if (array_key_exists(trim($atual[0]), $parse)) {
                                    $parsed = $parse[trim($atual[0])];

                                    if ($parsed) {
                                        $registro->orderBy($parsed, $atual[1]);
                                    }
                                }
                            }

                            break;

                        case 'campos':
                            if (is_array($val) && count($val) > 0) {
                                $campos = $this->montaCamposConsulta($registro, $val);
                            }
                            break;
                    }
                }
            }
            if ($campos) {
                $registro->select($campos);
            } else {
                $registro->select('osi.*', 'os.pessoa_id', 'os.filial_id', 'sr.name as name_servico');
            }
            //$registro = \App\::where('active', '=', 'yes')->get();
            $registro = $registro->where('os.active', '=', 'yes')->get();


            \DB::commit();

            return response()->json(['mensagem' => $registro, 'class' => 'success'], 201);
        } catch (ServicoItemException $e) {
            \DB::rollback();
            return response()->json(['errors' => ['error' => __('messages.server_error_details', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]) ]], 404);
        } catch (\Exception $e) {
            \DB::rollback();
            return response()->json(['errors' => ['error' => __('messages.server_error_details', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]) ]], 500);
        }
    }



    protected function validaRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'servico_id' => 'required|min:1',
        ], [
            'servico_id.required' => __('messages.service_required'),
            'servico_id.min' => __('messages.service_min'),

        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $msg = '';
            foreach ($errors->all() as $mensagem) {
                $msg .= $mensagem . '<br/>';
            }

            throw new ServicoItemException($msg);
        }

        return true;
    }
}
