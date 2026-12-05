<?php

namespace App\Application\Services\Dashboard;

use App\Domain\Dashboard\Repositories\DashboardRepositoryInterface;

/**
 * Monta os indicadores do painel: agendamentos, atendimentos (ordens de serviço),
 * recebimentos, contas a receber, contas a pagar e fluxo de caixa.
 */
class DashboardApplicationService implements DashboardApplicationServiceInterface
{
    /** Quantidade de meses exibidos no fluxo de caixa. */
    protected const CASH_FLOW_MONTHS = 6;

    public function __construct(protected DashboardRepositoryInterface $repository)
    {
    }

    public function indicators(array $filters = []): array
    {
        $start = $filters['dt_inicio'] ?? date('Y-m-01');
        $end = $filters['dt_fim'] ?? date('Y-m-t');
        $branchId = !empty($filters['filial_id']) ? (int) $filters['filial_id'] : null;
        $today = date('Y-m-d');

        // Período anterior com a mesma quantidade de dias, imediatamente antes do período escolhido.
        $days = (int) (new \DateTime($start))->diff(new \DateTime($end))->days + 1;
        $previousEnd = date('Y-m-d', strtotime($start . ' -1 day'));
        $previousStart = date('Y-m-d', strtotime($previousEnd . ' -' . ($days - 1) . ' days'));

        $receipts = $this->repository->receiptsTotal($start, $end, $branchId);
        $payments = $this->repository->paymentsTotal($start, $end, $branchId);

        return [
            'periodo' => [
                'inicio' => $start,
                'fim' => $end,
                'anterior_inicio' => $previousStart,
                'anterior_fim' => $previousEnd,
                'hoje' => $today,
                'filial_id' => $branchId,
            ],
            'agendamentos' => $this->appointments($start, $end, $previousStart, $previousEnd, $today, $branchId),
            'atendimentos' => $this->workOrders($start, $end, $previousStart, $previousEnd, $branchId),
            'recebimentos' => [
                'valor' => $receipts['valor'],
                'quantidade' => $receipts['quantidade'],
                'ticket_medio' => $this->divide($receipts['valor'], $receipts['quantidade']),
                'valor_periodo_anterior' => $this->repository->receiptsTotal($previousStart, $previousEnd, $branchId)['valor'],
                'por_forma_pagamento' => $this->repository->receiptsByPaymentMethod($start, $end, $branchId),
            ],
            'contas_receber' => $this->withDelinquency($this->repository->receivablesPosition($today, $branchId)),
            'contas_pagar' => array_merge(
                $this->withDelinquency($this->repository->payablesPosition($today, $branchId)),
                [
                    'pago_periodo' => $payments['valor'],
                    'pagamentos_periodo' => $payments['quantidade'],
                    'pago_periodo_anterior' => $this->repository->paymentsTotal($previousStart, $previousEnd, $branchId)['valor'],
                    'por_categoria' => array_map(
                        fn ($row) => $row + ['categoria_label' => $this->categoryLabel($row['categoria'])],
                        $this->repository->paymentsByCategory($start, $end, $branchId)
                    ),
                    'proximos_vencimentos' => array_map(
                        fn ($row) => $row + ['categoria_label' => $this->categoryLabel((string) $row['categoria'])],
                        $this->repository->upcomingPayables(date('Y-m-d', strtotime($today . ' +7 days')), $branchId)
                    ),
                ]
            ),
            'fluxo_caixa' => [
                'saldo_caixas' => $this->repository->cashBalance($branchId),
                'resultado_periodo' => round($receipts['valor'] - $payments['valor'], 2),
                'mensal' => $this->cashFlow($end, $branchId),
            ],
        ];
    }

    protected function appointments(string $start, string $end, string $previousStart, string $previousEnd, string $today, ?int $branchId): array
    {
        $byStatus = $this->repository->appointmentsByStatus($start, $end, $branchId);
        $total = array_sum($byStatus);
        $canceled = $byStatus['cancelado'] ?? 0;
        $finished = $byStatus['finalizado'] ?? 0;
        $nextWeek = date('Y-m-d', strtotime($today . ' +6 days'));

        return [
            'total' => $total,
            'pendentes' => $byStatus['pendente'] ?? 0,
            'remarcados' => $byStatus['remarcado'] ?? 0,
            'finalizados' => $finished,
            'cancelados' => $canceled,
            'taxa_cancelamento' => $this->percent($canceled, $total),
            'taxa_conclusao' => $this->percent($finished, $total - $canceled),
            'hoje' => $this->repository->countAppointmentsBetween($today, $today, $branchId),
            'proximos_7_dias' => $this->repository->countAppointmentsBetween($today, $nextWeek, $branchId),
            'total_periodo_anterior' => $this->repository->countAppointmentsBetween($previousStart, $previousEnd, $branchId),
            'por_dia' => $this->repository->appointmentsByDay($start, $end, $branchId),
            'por_tipo' => $this->repository->appointmentsByType($start, $end, $branchId),
            'por_profissional' => $this->repository->appointmentsByProfessional($start, $end, $branchId),
            'proximos' => $this->repository->upcomingAppointments($today, $branchId),
        ];
    }

    protected function workOrders(string $start, string $end, string $previousStart, string $previousEnd, ?int $branchId): array
    {
        $summary = $this->repository->workOrdersSummary($start, $end, $branchId);
        $previous = $this->repository->workOrdersSummary($previousStart, $previousEnd, $branchId);

        return $summary + [
            'ticket_medio' => $this->divide($summary['valor_concluidas'], $summary['concluidas']),
            'concluidas_periodo_anterior' => $previous['concluidas'],
            'valor_concluidas_periodo_anterior' => $previous['valor_concluidas'],
        ];
    }

    /**
     * Recebido x pago nos últimos meses (até o mês do fim do período).
     */
    protected function cashFlow(string $end, ?int $branchId): array
    {
        $lastMonth = new \DateTime(substr($end, 0, 7) . '-01');
        $firstMonth = (clone $lastMonth)->modify('-' . (self::CASH_FLOW_MONTHS - 1) . ' months');
        $rangeStart = $firstMonth->format('Y-m-d');
        $rangeEnd = $lastMonth->format('Y-m-t');

        $receipts = $this->repository->receiptsByMonth($rangeStart, $rangeEnd, $branchId);
        $payments = $this->repository->paymentsByMonth($rangeStart, $rangeEnd, $branchId);
        $months = [];

        for ($month = clone $firstMonth; $month <= $lastMonth; $month->modify('+1 month')) {
            $key = $month->format('Y-m');
            $received = $receipts[$key] ?? 0.0;
            $paid = $payments[$key] ?? 0.0;
            $months[] = ['mes' => $key, 'recebido' => $received, 'pago' => $paid, 'saldo' => round($received - $paid, 2)];
        }

        return $months;
    }

    protected function withDelinquency(array $position): array
    {
        return $position + ['inadimplencia' => $this->percent($position['vencido_valor'], $position['valor'])];
    }

    protected function categoryLabel(string $category): string
    {
        $key = 'account_payable.categories.' . $category;
        $label = __($key);

        return $label === $key ? $category : $label;
    }

    protected function percent(float $part, float $total): float
    {
        return $total > 0 ? round($part / $total * 100, 1) : 0.0;
    }

    protected function divide(float $value, int $quantity): float
    {
        return $quantity > 0 ? round($value / $quantity, 2) : 0.0;
    }
}
