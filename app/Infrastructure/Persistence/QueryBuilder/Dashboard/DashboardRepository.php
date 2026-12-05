<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\QueryBuilder\Dashboard;

use App\Domain\Dashboard\Repositories\DashboardRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\AccountPayable\AccountPayableRepository;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Consultas agregadas do painel (somente leitura).
 * Todas as datas chegam no formato Y-m-d; $branchId filtra por filial quando informado.
 */
class DashboardRepository implements DashboardRepositoryInterface
{
    /** Saldo do principal em aberto do contas a receber (mesma regra de ContaReceber::saldoPrincipal()). */
    protected const SQL_RECEIVABLE_OPEN = '(IFNULL(cr.vrLiquido, 0) - IFNULL(cr.vrDevolvido, 0)'
        . ' - (IFNULL(cr.vrPago, 0) - IFNULL(cr.vrJuros, 0) - IFNULL(cr.vrTaxa, 0) + IFNULL(cr.vrDesconto, 0)))';

    public function appointmentsByStatus(string $start, string $end, ?int $branchId): array
    {
        return $this->appointments($branchId)
            ->whereBetween('a.dt_inicio', [$start, $end])
            ->groupBy('a.status')
            ->get(['a.status', DB::raw('COUNT(*) as total')])
            ->mapWithKeys(fn ($row) => [(string) $row->status => (int) $row->total])
            ->all();
    }

    public function appointmentsByDay(string $start, string $end, ?int $branchId): array
    {
        return $this->appointments($branchId)
            ->whereBetween('a.dt_inicio', [$start, $end])
            ->where('a.status', '!=', 'cancelado')
            ->groupBy('a.dt_inicio')
            ->orderBy('a.dt_inicio')
            ->get([DB::raw('a.dt_inicio as data'), DB::raw('COUNT(*) as total')])
            ->map(fn ($row) => ['data' => (string) $row->data, 'total' => (int) $row->total])
            ->all();
    }

    public function appointmentsByType(string $start, string $end, ?int $branchId): array
    {
        return $this->appointments($branchId)
            ->whereBetween('a.dt_inicio', [$start, $end])
            ->where('a.status', '!=', 'cancelado')
            ->groupBy('a.tipo')
            ->orderByDesc('total')
            ->get([DB::raw("IFNULL(a.tipo, 'sem_tipo') as tipo"), DB::raw('COUNT(*) as total')])
            ->map(fn ($row) => ['tipo' => (string) $row->tipo, 'total' => (int) $row->total])
            ->all();
    }

    public function appointmentsByProfessional(string $start, string $end, ?int $branchId, int $limit = 5): array
    {
        return $this->appointments($branchId)
            ->join('profissionals as prof', 'prof.id', '=', 'a.profissional_id')
            ->join('pessoas as pprof', 'pprof.id', '=', 'prof.pessoa_id')
            ->whereBetween('a.dt_inicio', [$start, $end])
            ->where('a.status', '!=', 'cancelado')
            ->groupBy('prof.id', 'pprof.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get([
                DB::raw('prof.id as profissional_id'),
                DB::raw('pprof.name as profissional'),
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN a.status = 'finalizado' THEN 1 ELSE 0 END) as finalizados"),
            ])
            ->map(fn ($row) => [
                'profissional_id' => (int) $row->profissional_id,
                'profissional' => (string) $row->profissional,
                'total' => (int) $row->total,
                'finalizados' => (int) $row->finalizados,
            ])
            ->all();
    }

    public function countAppointmentsBetween(string $start, string $end, ?int $branchId): int
    {
        return $this->appointments($branchId)
            ->whereBetween('a.dt_inicio', [$start, $end])
            ->whereIn('a.status', ['pendente', 'remarcado', 'finalizado'])
            ->count();
    }

    public function upcomingAppointments(string $from, ?int $branchId, int $limit = 8): array
    {
        return $this->appointments($branchId)
            ->join('pessoas as cli', 'cli.id', '=', 'a.pessoa_id')
            ->leftJoin('profissionals as prof', 'prof.id', '=', 'a.profissional_id')
            ->leftJoin('pessoas as pprof', 'pprof.id', '=', 'prof.pessoa_id')
            ->where('a.dt_inicio', '>=', $from)
            ->whereIn('a.status', ['pendente', 'remarcado'])
            ->orderBy('a.dt_inicio')
            ->orderBy('a.hr_inicio')
            ->limit($limit)
            ->get([
                'a.id', 'a.dt_inicio', 'a.hr_inicio', 'a.tipo', 'a.status',
                DB::raw('IFNULL(a.name_atendido, cli.name) as cliente'),
                DB::raw('pprof.name as profissional'),
            ])
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function workOrdersSummary(string $start, string $end, ?int $branchId): array
    {
        $amount = 'IFNULL(NULLIF(os.vr_final, 0), IFNULL(os.vrTotal, 0))';

        $concluded = $this->workOrders($branchId)
            ->where('os.status', '=', 'concluido')
            ->whereBetween(DB::raw('IFNULL(os.td_conclusao, DATE(os.updated_at))'), [$start, $end])
            ->first([DB::raw('COUNT(*) as quantidade'), DB::raw("SUM({$amount}) as valor")]);

        $canceled = $this->workOrders($branchId)
            ->where('os.status', '=', 'cancelado')
            ->whereBetween(DB::raw('IFNULL(os.td_cancelamento, DATE(os.updated_at))'), [$start, $end])
            ->count();

        $open = $this->workOrders($branchId)
            ->whereIn('os.status', ['aberto', 'aguardando'])
            ->first([DB::raw('COUNT(*) as quantidade'), DB::raw("SUM({$amount}) as valor")]);

        return [
            'concluidas' => (int) ($concluded->quantidade ?? 0),
            'valor_concluidas' => round((float) ($concluded->valor ?? 0), 2),
            'canceladas' => $canceled,
            'abertas' => (int) ($open->quantidade ?? 0),
            'valor_abertas' => round((float) ($open->valor ?? 0), 2),
        ];
    }

    public function receiptsTotal(string $start, string $end, ?int $branchId): array
    {
        $row = $this->paidReceivableItems($start, $end, $branchId)
            ->first([DB::raw('COUNT(*) as quantidade'), DB::raw('SUM(IFNULL(cri.vrPago, 0)) as valor')]);

        return ['quantidade' => (int) ($row->quantidade ?? 0), 'valor' => round((float) ($row->valor ?? 0), 2)];
    }

    public function receiptsByPaymentMethod(string $start, string $end, ?int $branchId): array
    {
        return $this->paidReceivableItems($start, $end, $branchId)
            ->leftJoin('forma_pagamentos as fp', 'fp.id', '=', 'cri.forma_pagamentos_id')
            ->groupBy('fp.id', 'fp.name')
            ->orderByDesc('valor')
            ->get([DB::raw("IFNULL(fp.name, '-') as forma"), DB::raw('SUM(IFNULL(cri.vrPago, 0)) as valor')])
            ->map(fn ($row) => ['forma' => (string) $row->forma, 'valor' => round((float) $row->valor, 2)])
            ->all();
    }

    public function receiptsByMonth(string $start, string $end, ?int $branchId): array
    {
        return $this->paidReceivableItems($start, $end, $branchId)
            ->groupBy(DB::raw("DATE_FORMAT(cri.dtBaixa, '%Y-%m')"))
            ->get([DB::raw("DATE_FORMAT(cri.dtBaixa, '%Y-%m') as mes"), DB::raw('SUM(IFNULL(cri.vrPago, 0)) as valor')])
            ->mapWithKeys(fn ($row) => [(string) $row->mes => round((float) $row->valor, 2)])
            ->all();
    }

    public function paymentsTotal(string $start, string $end, ?int $branchId): array
    {
        $row = $this->paidPayableItems($start, $end, $branchId)
            ->first([DB::raw('COUNT(*) as quantidade'), DB::raw('SUM(IFNULL(cpi.vrPago, 0)) as valor')]);

        return ['quantidade' => (int) ($row->quantidade ?? 0), 'valor' => round((float) ($row->valor ?? 0), 2)];
    }

    public function paymentsByCategory(string $start, string $end, ?int $branchId): array
    {
        return $this->paidPayableItems($start, $end, $branchId)
            ->groupBy('cp.categoria')
            ->orderByDesc('valor')
            ->get(['cp.categoria', DB::raw('SUM(IFNULL(cpi.vrPago, 0)) as valor')])
            ->map(fn ($row) => ['categoria' => (string) $row->categoria, 'valor' => round((float) $row->valor, 2)])
            ->all();
    }

    public function paymentsByMonth(string $start, string $end, ?int $branchId): array
    {
        return $this->paidPayableItems($start, $end, $branchId)
            ->groupBy(DB::raw("DATE_FORMAT(cpi.dtBaixa, '%Y-%m')"))
            ->get([DB::raw("DATE_FORMAT(cpi.dtBaixa, '%Y-%m') as mes"), DB::raw('SUM(IFNULL(cpi.vrPago, 0)) as valor')])
            ->mapWithKeys(fn ($row) => [(string) $row->mes => round((float) $row->valor, 2)])
            ->all();
    }

    public function receivablesPosition(string $today, ?int $branchId): array
    {
        return $this->position(
            DB::table('conta_recebers as cr')->where('cr.active', 'yes')->whereNull('cr.deleted_at')->where('cr.status', 'aberto')
                ->when($branchId, fn ($query) => $query->where('cr.filial_id', $branchId)),
            'cr',
            self::SQL_RECEIVABLE_OPEN,
            $today
        );
    }

    public function payablesPosition(string $today, ?int $branchId): array
    {
        return $this->position(
            DB::table('conta_pagars as cp')->where('cp.active', 'yes')->whereNull('cp.deleted_at')->where('cp.status', 'aberto')
                ->when($branchId, fn ($query) => $query->where('cp.filial_id', $branchId)),
            'cp',
            AccountPayableRepository::SQL_OPEN_AMOUNT,
            $today
        );
    }

    public function upcomingPayables(string $until, ?int $branchId, int $limit = 6): array
    {
        return DB::table('conta_pagars as cp')
            ->join('pessoas', 'pessoas.id', '=', 'cp.pessoa_id')
            ->where('cp.active', 'yes')
            ->whereNull('cp.deleted_at')
            ->where('cp.status', 'aberto')
            ->where('cp.dtVencimento', '<=', $until)
            ->when($branchId, fn ($query) => $query->where('cp.filial_id', $branchId))
            ->orderBy('cp.dtVencimento')
            ->limit($limit)
            ->get([
                'cp.id', 'cp.descricao', 'cp.categoria', 'cp.dtVencimento',
                DB::raw('pessoas.name as fornecedor'),
                DB::raw(AccountPayableRepository::SQL_OPEN_AMOUNT . ' as valor'),
            ])
            ->map(fn ($row) => array_merge((array) $row, ['valor' => round((float) $row->valor, 2)]))
            ->all();
    }

    public function cashBalance(?int $branchId): float
    {
        return round((float) DB::table('caixas')
            ->where('active', 'yes')
            ->whereNull('deleted_at')
            ->when($branchId, fn ($query) => $query->where('filial_id', $branchId))
            ->sum('vrSaldo'), 2);
    }

    /**
     * Total, vencido e a vencer (7 e 30 dias) de uma carteira em aberto.
     */
    protected function position(Builder $query, string $alias, string $openAmountSql, string $today): array
    {
        $in7 = date('Y-m-d', strtotime($today . ' +7 days'));
        $in30 = date('Y-m-d', strtotime($today . ' +30 days'));
        $due = "{$alias}.dtVencimento";

        $row = $query->first([
            DB::raw('COUNT(*) as quantidade'),
            DB::raw("SUM({$openAmountSql}) as valor"),
            DB::raw("SUM(CASE WHEN {$due} < '{$today}' THEN 1 ELSE 0 END) as vencido_qtd"),
            DB::raw("SUM(CASE WHEN {$due} < '{$today}' THEN {$openAmountSql} ELSE 0 END) as vencido_valor"),
            DB::raw("SUM(CASE WHEN {$due} BETWEEN '{$today}' AND '{$in7}' THEN {$openAmountSql} ELSE 0 END) as a_vencer_7"),
            DB::raw("SUM(CASE WHEN {$due} BETWEEN '{$today}' AND '{$in30}' THEN {$openAmountSql} ELSE 0 END) as a_vencer_30"),
            DB::raw("SUM(CASE WHEN {$due} = '{$today}' THEN {$openAmountSql} ELSE 0 END) as vence_hoje"),
        ]);

        return [
            'quantidade' => (int) ($row->quantidade ?? 0),
            'valor' => round((float) ($row->valor ?? 0), 2),
            'vencido_quantidade' => (int) ($row->vencido_qtd ?? 0),
            'vencido_valor' => round((float) ($row->vencido_valor ?? 0), 2),
            'vence_hoje' => round((float) ($row->vence_hoje ?? 0), 2),
            'a_vencer_7_dias' => round((float) ($row->a_vencer_7 ?? 0), 2),
            'a_vencer_30_dias' => round((float) ($row->a_vencer_30 ?? 0), 2),
        ];
    }

    protected function appointments(?int $branchId): Builder
    {
        return DB::table('atendimentos as a')
            ->where('a.active', 'yes')
            ->whereNull('a.deleted_at')
            ->when($branchId, fn ($query) => $query->where('a.filial_id', $branchId));
    }

    protected function workOrders(?int $branchId): Builder
    {
        return DB::table('ordem_servicos as os')
            ->where('os.active', 'yes')
            ->when($branchId, fn ($query) => $query->where('os.filial_id', $branchId));
    }

    protected function paidReceivableItems(string $start, string $end, ?int $branchId): Builder
    {
        return DB::table('conta_receber_items as cri')
            ->join('conta_recebers as cr', 'cr.id', '=', 'cri.conta_receber_id')
            ->where('cri.active', 'yes')
            ->whereNull('cri.deleted_at')
            ->where('cri.status', 'pago')
            ->whereBetween('cri.dtBaixa', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->when($branchId, fn ($query) => $query->where('cr.filial_id', $branchId));
    }

    protected function paidPayableItems(string $start, string $end, ?int $branchId): Builder
    {
        return DB::table('conta_pagar_items as cpi')
            ->join('conta_pagars as cp', 'cp.id', '=', 'cpi.conta_pagar_id')
            ->where('cpi.active', 'yes')
            ->whereNull('cpi.deleted_at')
            ->where('cpi.status', 'pago')
            ->whereBetween('cpi.dtBaixa', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->when($branchId, fn ($query) => $query->where('cp.filial_id', $branchId));
    }
}
