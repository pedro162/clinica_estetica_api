<?php

namespace App\Http\Controllers\Admin;

use App\Atestado;
use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Atestados e declarações emitidos pela clínica.
 * Respostas no formato V1: { success, data, message? }; erros { message, errors }.
 */
class AtestadoController extends Controller
{
    protected const ITENS_PER_PAGE = 10;
    protected const SORTABLE = ['id', 'dt_atendimento', 'created_at', 'tipo'];

    /** Relações usadas na visualização / impressão / envio. */
    protected const RELATIONS_INFO = [
        'pessoa.logradouro.estado_logradouro',
        'pessoa.telefone',
        'profissional.pessoa',
        'profissional.especialidade',
        'filial.pessoa.logradouro.estado_logradouro',
        'filial.pessoa.telefone',
    ];

    public function json(Request $request): JsonResponse
    {
        $consulta = $request->all();
        $query = $this->baseQuery()->with(['pessoa:id,name', 'profissional.pessoa:id,name']);

        foreach (['id', 'pessoa_id', 'profissional_id', 'atendimento_id', 'tipo', 'status', 'filial_id'] as $key) {
            if (isset($consulta[$key]) && trim((string) $consulta[$key], ', ') !== '') {
                $query->whereIn($key, explode(',', trim((string) $consulta[$key], ', ')));
            }
        }

        if (!empty($consulta['name_pessoa'])) {
            $nome = $consulta['name_pessoa'];
            $query->whereHas('pessoa', fn ($q) => $q->where('name', 'like', '%' . $nome . '%'));
        }

        if (!empty($consulta['dt_periodo']) && str_contains($consulta['dt_periodo'], ',')) {
            [$inicio, $fim] = explode(',', $consulta['dt_periodo']);
            $query->whereBetween('dt_atendimento', [$inicio ?: '1900-01-01', $fim ?: '2999-12-31']);
        }

        [$campo, $direcao] = array_pad(explode('-', $consulta['ordem'] ?? 'id-desc'), 2, 'desc');
        $campo = in_array($campo, self::SORTABLE, true) ? $campo : 'id';
        $direcao = strtolower($direcao) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($campo, $direcao);

        if (!empty($consulta['usePaginate'])) {
            $porPagina = (int) ($consulta['nr_itens_per_page'] ?? self::ITENS_PER_PAGE);
            $data = $query->paginate($porPagina > 0 ? min($porPagina, 200) : self::ITENS_PER_PAGE);
        } else {
            $data = $query->limit(min((int) ($consulta['limite'] ?? 500), 1000))->get();
        }

        return ApiResponseClass::sendRequest(['data' => $data], '');
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $this->validated($request);
        $user = Auth::user();

        $atestado = DB::transaction(function () use ($dados, $user) {
            return Atestado::create(array_merge($dados, [
                'filial_id' => $dados['filial_id'] ?? $user->filial_id,
                'status' => 'emitido',
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'active' => 'yes',
            ]));
        });

        return ApiResponseClass::sendRequest($this->load($atestado->id), __('atestado.created'), JsonResponse::HTTP_CREATED);
    }

    public function info($id): JsonResponse
    {
        $atestado = $this->load($id);
        if (!$atestado) {
            return $this->error(__('atestado.not_found'), JsonResponse::HTTP_NOT_FOUND);
        }

        return ApiResponseClass::sendRequest($atestado, '');
    }

    public function update(Request $request, $id): JsonResponse
    {
        $atestado = $this->baseQuery()->where('id', $id)->first();
        if (!$atestado) {
            return $this->error(__('atestado.not_found'), JsonResponse::HTTP_NOT_FOUND);
        }
        if ($atestado->status !== 'emitido') {
            return $this->error(__('atestado.not_editable'), JsonResponse::HTTP_BAD_REQUEST);
        }

        $dados = $this->validated($request);
        $atestado->update(array_merge($dados, ['user_update_id' => Auth::id()]));

        return ApiResponseClass::sendRequest($this->load($atestado->id), __('atestado.updated'));
    }

    public function cancelar(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ds_cancelamento' => 'required|string|min:2|max:500',
        ], [
            'ds_cancelamento.*' => __('atestado.cancel_reason_required'),
        ]);
        if ($validator->fails()) {
            return $this->error(implode("\n", $validator->errors()->all()), JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $atestado = $this->baseQuery()->where('id', $id)->first();
        if (!$atestado) {
            return $this->error(__('atestado.not_found'), JsonResponse::HTTP_NOT_FOUND);
        }
        if ($atestado->status === 'cancelado') {
            return $this->error(__('atestado.already_canceled'), JsonResponse::HTTP_BAD_REQUEST);
        }

        $atestado->update([
            'status' => 'cancelado',
            'ds_cancelamento' => trim($request->input('ds_cancelamento')),
            'dt_cancelamento' => now(),
            'user_update_id' => Auth::id(),
        ]);

        return ApiResponseClass::sendRequest($this->load($atestado->id), __('atestado.canceled'));
    }

    /** Atestados ativos do tenant do usuário. */
    protected function baseQuery()
    {
        $query = Atestado::where('active', 'yes');
        $tenantId = Auth::user()->tenant_id ?? null;
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }
        return $query;
    }

    protected function load($id): ?Atestado
    {
        return $this->baseQuery()->with(self::RELATIONS_INFO)->where('id', $id)->first();
    }

    protected function error(string $message, int $code): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => [$message]], $code);
    }

    /** Valida e normaliza os campos de cadastro/edição. */
    protected function validated(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'pessoa_id' => 'required|integer|exists:App\Pessoa,id',
            'profissional_id' => 'nullable|integer|exists:App\Profissional,id',
            'filial_id' => 'nullable|integer|exists:App\Filial,id',
            'atendimento_id' => 'nullable|integer|exists:App\Atendimento,id',
            'tipo' => ['required', Rule::in(Atestado::TIPOS)],
            'dt_atendimento' => 'required|date',
            'hr_inicio' => 'nullable|date_format:H:i',
            'hr_fim' => 'nullable|date_format:H:i|after:hr_inicio',
            'dt_inicio_afastamento' => 'nullable|date|required_if:tipo,afastamento',
            'dias_afastamento' => 'nullable|integer|min:1|max:365|required_if:tipo,afastamento',
            'cid' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z][0-9]{2}(\.?[0-9A-Za-z]{1,2})?$/'],
            'exibir_cid' => ['nullable', Rule::in(['yes', 'no'])],
            'acompanhante_nome' => 'nullable|string|max:255|required_if:tipo,acompanhante',
            'acompanhante_documento' => 'nullable|string|max:50',
            'acompanhante_parentesco' => 'nullable|string|max:100',
            'texto' => 'required|string|min:10|max:5000',
            'registro_profissional' => 'nullable|string|max:150',
            'local_emissao' => 'nullable|string|max:150',
        ], [
            'pessoa_id.*' => __('atestado.person_required'),
            'tipo.*' => __('atestado.type_invalid'),
            'dt_atendimento.*' => __('atestado.date_required'),
            'hr_inicio.*' => __('atestado.time_invalid'),
            'hr_fim.after' => __('atestado.end_time_after_start'),
            'hr_fim.*' => __('atestado.time_invalid'),
            'dt_inicio_afastamento.*' => __('atestado.leave_start_required'),
            'dias_afastamento.*' => __('atestado.leave_days_invalid'),
            'cid.*' => __('atestado.cid_invalid'),
            'acompanhante_nome.*' => __('atestado.companion_required'),
            'texto.*' => __('atestado.text_required'),
        ]);

        if ($validator->fails()) {
            ApiResponseClass::throw(
                new \InvalidArgumentException('validation'),
                implode("\n", array_unique($validator->errors()->all())),
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $dados = $validator->validated();
        $dados['cid'] = isset($dados['cid']) && $dados['cid'] !== '' ? strtoupper($dados['cid']) : null;
        $dados['exibir_cid'] = ($dados['exibir_cid'] ?? 'no') === 'yes' && $dados['cid'] ? 'yes' : 'no';

        // Campos que não se aplicam ao tipo são limpos para não aparecerem no documento.
        if ($dados['tipo'] !== 'afastamento') {
            $dados['dt_inicio_afastamento'] = null;
            $dados['dias_afastamento'] = null;
        }
        if ($dados['tipo'] !== 'acompanhante') {
            $dados['acompanhante_nome'] = null;
            $dados['acompanhante_documento'] = null;
            $dados['acompanhante_parentesco'] = null;
        }

        return $dados;
    }
}
