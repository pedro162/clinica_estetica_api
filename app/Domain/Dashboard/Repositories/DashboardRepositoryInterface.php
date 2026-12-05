<?php

namespace App\Domain\Dashboard\Repositories;

/**
 * Indicadores agregados do painel (datas em Y-m-d).
 */
interface DashboardRepositoryInterface
{
    public function appointmentsByStatus(string $start, string $end, ?int $branchId): array;
    public function appointmentsByDay(string $start, string $end, ?int $branchId): array;
    public function appointmentsByType(string $start, string $end, ?int $branchId): array;
    public function appointmentsByProfessional(string $start, string $end, ?int $branchId, int $limit = 5): array;
    public function countAppointmentsBetween(string $start, string $end, ?int $branchId): int;
    public function upcomingAppointments(string $from, ?int $branchId, int $limit = 8): array;
    public function workOrdersSummary(string $start, string $end, ?int $branchId): array;
    public function receiptsTotal(string $start, string $end, ?int $branchId): array;
    public function receiptsByPaymentMethod(string $start, string $end, ?int $branchId): array;
    public function receiptsByMonth(string $start, string $end, ?int $branchId): array;
    public function paymentsTotal(string $start, string $end, ?int $branchId): array;
    public function paymentsByCategory(string $start, string $end, ?int $branchId): array;
    public function paymentsByMonth(string $start, string $end, ?int $branchId): array;
    public function receivablesPosition(string $today, ?int $branchId): array;
    public function payablesPosition(string $today, ?int $branchId): array;
    public function upcomingPayables(string $until, ?int $branchId, int $limit = 6): array;
    public function cashBalance(?int $branchId): float;
}
