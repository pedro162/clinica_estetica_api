<?php

namespace App\Http\Controllers\Admin;

use App\Agenda;
use App\Atendimento;
use App\Exceptions\AtendimentoException;
use App\Helpers\AtendimentoHelper;
use App\Http\Controllers\Controller;
use App\Profissional;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AtendimentoController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function json(Request $request)
    {
        try {
            DB::beginTransaction();

            $consulta = $request->all();

            $objAtendimentoHelper = new AtendimentoHelper();

            $registro = $objAtendimentoHelper->json($consulta);

            DB::commit();

            //dd( $registro);

            return response()->json(['mensagem' => $registro, 'class' => 'sucess'], 200);
        } catch (AtendimentoException $e) {
            DB::rollback();
            return response()->json(['mensagem' => $e->getMessage()], 404);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error_details', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()])], 500);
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

            DB::beginTransaction();

            $dados = $request->all();

            $objAtendimentoHelper = new AtendimentoHelper();

            $registro = $objAtendimentoHelper->store($dados);

            DB::commit();

            return response()->json(['mensagem' => $registro, 'class' => 'sucess'], 200);
        } catch (AtendimentoException $e) {
            DB::rollback();
            return response()->json(['mensagem' => $e->getMessage()], 404);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error_details', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()])], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    public function info(Request $request, $id)
    {

        try {
            DB::beginTransaction();

            $dados = $request->all();
            $objAtendimentoHelper = new AtendimentoHelper();

            $registro = $objAtendimentoHelper->info($dados, $id);

            DB::commit();

            return response()->json(['mensagem' => $registro, 'class' => 'sucess'], 200);
        } catch (AtendimentoException $e) {
            DB::rollback();
            return response()->json(['mensagem' => $e->getMessage()], 404);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error_details', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()])], 500);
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

            DB::beginTransaction();

            $dados = $request->all();

            $atendimento = Atendimento::where('active', '=', 'yes')->where('id', '=', $id)->first();

            if (!$atendimento) {
                throw new AtendimentoException(__('appointment.not_identified'));
            }

            if (in_array($atendimento->status, ['cancelado', 'finalizado'])) {
                throw new AtendimentoException(__('appointment.status_not_editable', ['status' => $atendimento->status]));
            }

            $profissional = Profissional::where('id', '=', $dados['profissional_id'])->where('active', '=', 'yes')->first();
            if (!$profissional) {
                throw new AtendimentoException(__('messages.professional_not_identified'));
            }

            $dtInicio = $dados['dt_inicio'];
            $hrInicio = $dados['hr_inicio'];

            // O novo horário não pode conflitar com outro compromisso pendente do profissional.
            $conflito = Agenda::where('pessoa_id', '=', $profissional->pessoa_id)
                ->where('active', '=', 'yes')
                ->where('data', '=', $dtInicio)
                ->where('hora', '=', $hrInicio)
                ->whereIn('status', ['pendente'])
                ->where(function ($query) use ($atendimento) {
                    $query->where('referencia', '!=', 'atendimentos')
                        ->orWhereNull('referencia')
                        ->orWhere('referencia_id', '!=', $atendimento->id);
                })
                ->first();

            if ($conflito) {
                throw new AtendimentoException(__('appointment.time_unavailable'));
            }

            //filial_id
            $dadosRequest = [];

            $dadosRequest['user_update_id']     = Auth::User()->id;
            $dadosRequest['historico']          = $dados['historico'];
            $dadosRequest['dt_inicio']          = $dtInicio;
            $dadosRequest['hr_inicio']          = $hrInicio;
            $dadosRequest['prioridade']         = $dados['prioridade'];
            $dadosRequest['tipo']               = $dados['tipo'] ?? 'consulta';
            $dadosRequest['profissional_id']    = $profissional->id;

            $atendimento->update($dadosRequest);

            // Mantém a agenda do profissional sincronizada com o atendimento.
            Agenda::where('referencia', '=', 'atendimentos')
                ->where('referencia_id', '=', $atendimento->id)
                ->where('active', '=', 'yes')
                ->where('status', '=', 'pendente')
                ->update([
                    'data' => $dtInicio,
                    'hora' => $hrInicio,
                    'pessoa_id' => $profissional->pessoa_id,
                    'descricao' => ucfirst($dadosRequest['tipo']),
                    'user_update_id' => Auth::User()->id,
                ]);

            DB::commit();

            return response()->json(['mensagem' => $atendimento, 'class' => 'sucess'], 200);
        } catch (AtendimentoException $e) {
            DB::rollback();
            return response()->json(['mensagem' => $e->getMessage()], 404);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error_details', ['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()])], 500);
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
            DB::beginTransaction();

            $dadosRequest = [];

            $dadosRequest['user_update_id']     = Auth::User()->id; //trocar pelo id do usuario logado
            $dadosRequest['active']             = 'no';
            $atendimento = Atendimento::where('active', '=', 'yes')->where('id', '=', $id)->first();

            if (!$atendimento) {
                throw new AtendimentoException(__('appointment.not_identified'));
            }

            $atendimento->update($dadosRequest);
            $atendimento->delete();

            // Libera o horário do profissional.
            Agenda::where('referencia', '=', 'atendimentos')
                ->where('referencia_id', '=', $atendimento->id)
                ->where('status', '=', 'pendente')
                ->update(['status' => 'cancelada', 'dt_cancelamento' => now(), 'user_update_id' => Auth::User()->id]);

            DB::commit();

            return response()->json(['mensagem' => [], 'class' => 'sucess'], 200);
        } catch (AtendimentoException $th) {
            DB::rollback();

            return response()->json(['mensagem' => $th->getMessage(), 'class' => 'warning'], 400);

            //throw $th;
        } catch (\Exception $th) {
            DB::rollback();

            return response()->json(['mensagem' => __('messages.server_error'), 'class' => 'warning'], 500);
            //throw $th;
        }
    }

    /**
     * Cancela o atendimento e libera o horário na agenda do profissional.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function cancelar(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'ds_cancelamento' => 'required|min:2|max:500',
            ], [
                'ds_cancelamento.required' => __('appointment.cancel_reason_required'),
                'ds_cancelamento.min' => __('appointment.cancel_reason_min'),
                'ds_cancelamento.max' => __('appointment.cancel_reason_max'),
            ]);

            if ($validator->fails()) {
                throw new AtendimentoException(implode('<br/>', $validator->errors()->all()));
            }

            DB::beginTransaction();

            $atendimento = Atendimento::where('active', '=', 'yes')->where('id', '=', $id)->first();

            if (!$atendimento) {
                throw new AtendimentoException(__('appointment.not_identified'));
            }

            if (in_array($atendimento->status, ['cancelado', 'finalizado'])) {
                throw new AtendimentoException(__('appointment.status_not_cancelable', ['status' => $atendimento->status]));
            }

            $pessoaCancelamentoId = Auth::User()->pessoa->id ?? null;

            $atendimento->update([
                'status' => 'cancelado',
                'ds_cancelamento' => trim($request->input('ds_cancelamento')),
                'dt_cancelamento' => now(),
                'pess_cancel_id' => $pessoaCancelamentoId,
                'user_update_id' => Auth::User()->id,
            ]);

            Agenda::where('referencia', '=', 'atendimentos')
                ->where('referencia_id', '=', $atendimento->id)
                ->where('status', '=', 'pendente')
                ->update([
                    'status' => 'cancelada',
                    'dt_cancelamento' => now(),
                    'pess_cancel_id' => $pessoaCancelamentoId,
                    'user_update_id' => Auth::User()->id,
                ]);

            DB::commit();

            return response()->json(['mensagem' => $atendimento, 'class' => 'sucess'], 200);
        } catch (AtendimentoException $e) {
            DB::rollback();
            return response()->json(['mensagem' => $e->getMessage(), 'class' => 'warning'], 400);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['mensagem' => __('messages.server_error_message', ['message' => $e->getMessage()])], 500);
        }
    }

    /**
     * Conclui (finaliza) o atendimento, registrando os valores cobrados,
     * e marca o compromisso do profissional na agenda como concluído.
     * A cobrança (contas a receber) é lançada à parte, com referencia = "atendimentos".
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function finalizar(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'vr_atendimento' => 'nullable|numeric|min:0',
                'vr_desconto' => 'nullable|numeric|min:0',
                'vr_acrescimo' => 'nullable|numeric|min:0',
                'ds_conclusao' => 'nullable|max:255',
            ], [
                'vr_atendimento.numeric' => __('appointment.value_invalid'),
                'vr_atendimento.min' => __('appointment.value_invalid'),
                'vr_desconto.numeric' => __('appointment.value_invalid'),
                'vr_desconto.min' => __('appointment.value_invalid'),
                'vr_acrescimo.numeric' => __('appointment.value_invalid'),
                'vr_acrescimo.min' => __('appointment.value_invalid'),
                'ds_conclusao.max' => __('appointment.finish_note_max'),
            ]);

            if ($validator->fails()) {
                throw new AtendimentoException(implode('<br/>', $validator->errors()->all()));
            }

            DB::beginTransaction();

            $atendimento = Atendimento::where('active', '=', 'yes')->where('id', '=', $id)->lockForUpdate()->first();

            if (!$atendimento) {
                throw new AtendimentoException(__('appointment.not_identified'));
            }

            if (in_array($atendimento->status, ['cancelado', 'finalizado'])) {
                throw new AtendimentoException(__('appointment.status_not_finishable', ['status' => $atendimento->status]));
            }

            $vrAtendimento = (float) ($request->input('vr_atendimento') ?? 0);
            $vrDesconto = (float) ($request->input('vr_desconto') ?? 0);
            $vrAcrescimo = (float) ($request->input('vr_acrescimo') ?? 0);

            if (($vrAtendimento + $vrAcrescimo - $vrDesconto) < 0) {
                throw new AtendimentoException(__('appointment.discount_greater_than_value'));
            }

            $dadosRequest = [
                'status' => 'finalizado',
                'vr_atendimento' => $vrAtendimento,
                'vr_desconto' => $vrDesconto,
                'vr_acrescimo' => $vrAcrescimo,
                'user_update_id' => Auth::User()->id,
            ];

            // Registra o fim do atendimento quando não informado no agendamento.
            if (empty($atendimento->dt_fim)) {
                $dadosRequest['dt_fim'] = now()->toDateString();
                $dadosRequest['hr_fim'] = now()->format('H:i');
            }

            $conclusao = trim((string) $request->input('ds_conclusao', ''));
            if ($conclusao !== '') {
                $dadosRequest['historico'] = mb_substr(trim($atendimento->historico . ' | ' . __('appointment.finish_note_prefix') . ': ' . $conclusao), 0, 255);
            }

            $atendimento->update($dadosRequest);

            Agenda::where('referencia', '=', 'atendimentos')
                ->where('referencia_id', '=', $atendimento->id)
                ->where('active', '=', 'yes')
                ->where('status', '=', 'pendente')
                ->update([
                    'status' => 'concluida',
                    'user_update_id' => Auth::User()->id,
                ]);

            DB::commit();

            return response()->json(['mensagem' => $atendimento->fresh(), 'class' => 'sucess'], 200);
        } catch (AtendimentoException $e) {
            DB::rollback();
            return response()->json(['mensagem' => $e->getMessage(), 'class' => 'warning'], 400);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['mensagem' => __('messages.server_error_message', ['message' => $e->getMessage()])], 500);
        }
    }

    protected function validaRequest(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'historico' => 'required|max:255|min:2',
            'profissional_id' => 'required|integer|min:1',
            'pessoa_id' => 'required|integer|min:1',
            'prioridade' => 'required',
            'dt_inicio' => 'required',
            'hr_inicio' => 'required',
        ], [
            'historico.required' => __('messages.description_required'),
            'historico.max' => __('messages.description_max'),
            'historico.min' => __('messages.description_min'),
            'profissional_id.required' => __('messages.professional_required'),
            'profissional_id.min' => __('messages.professional_min_value'),
            'pessoa_id.required' => __('messages.person_required'),
            'pessoa_id.min' => __('appointment.person_min_value'),
            'prioridade.required' => __('appointment.priority_required'),
            'dt_inicio.required' => __('appointment.date_required'),
            'hr_inicio.required' => __('messages.time_required'),
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $msg = '';
            foreach ($errors->all() as $mensagem) {
                $msg .= $mensagem . '<br/>';
            }

            throw new AtendimentoException($msg);
        }

        return true;
    }

    protected function validaStatusAtendimentoRequest(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'status' => 'required',
            Rule::in(['remarcado', 'finalizado', 'cancelado', 'pendente'])
        ], [
            'status.required' => __('appointment.invalid_status'),
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $msg = '';
            foreach ($errors->all() as $mensagem) {
                $msg .= $mensagem . '<br/>';
            }

            throw new AtendimentoException($msg);
        }

        return true;
    }
}
