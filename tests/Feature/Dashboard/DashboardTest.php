<?php

namespace Tests\Feature\Dashboard;

use App\Caixa;
use App\ContaPagar;
use App\ContaPagarItem;
use App\ContaReceber;
use App\ContaReceberItem;
use App\Filial;
use App\Pessoa;
use App\Profissional;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Indicadores do painel, isolados por uma filial criada para cada teste.
 */
class DashboardTest extends TestCase
{
    private Filial $branch;

    protected function setUp(): void
    {
        parent::setUp();

        Passport::actingAs(factory(User::class)->create(['type' => 'internal']));

        // As factories usam Filial::first() como padrão: garante que ela não seja a filial do teste.
        if (!Filial::exists()) {
            factory(Filial::class)->create();
        }

        $this->branch = factory(Filial::class)->create();
    }

    public function testReturnsFinancialIndicatorsForThePeriodAndBranch()
    {
        $today = date('Y-m-d');
        $start = date('Y-m-01');
        $end = date('Y-m-t');

        // Contas a receber: um vencido (100) e um a vencer em 3 dias (50).
        $overdue = factory(ContaReceber::class)->create(['filial_id' => $this->branch->id, 'vrLiquido' => 100, 'vrBruto' => 100, 'dtVencimento' => date('Y-m-d', strtotime('-3 days'))]);
        factory(ContaReceber::class)->create(['filial_id' => $this->branch->id, 'vrLiquido' => 50, 'vrBruto' => 50, 'dtVencimento' => date('Y-m-d', strtotime('+3 days'))]);

        // Recebimento de 80 hoje.
        factory(ContaReceberItem::class)->create(['conta_receber_id' => $overdue->id, 'status' => 'pago', 'vrPago' => 80, 'vrLiquido' => 80, 'dtBaixa' => $today . ' 10:00:00']);

        // Contas a pagar: 200 em aberto vencendo hoje e um pagamento de 30 (impostos) hoje.
        factory(ContaPagar::class)->create(['filial_id' => $this->branch->id, 'vrLiquido' => 200, 'vrBruto' => 200, 'dtVencimento' => $today, 'categoria' => 'aluguel']);
        $paidPayable = factory(ContaPagar::class)->create(['filial_id' => $this->branch->id, 'vrLiquido' => 30, 'vrBruto' => 30, 'vrPago' => 30, 'status' => 'pago', 'categoria' => 'impostos']);
        factory(ContaPagarItem::class)->create(['conta_pagar_id' => $paidPayable->id, 'status' => 'pago', 'vrPago' => 30, 'vrLiquido' => 30, 'dtBaixa' => $today . ' 11:00:00']);

        factory(Caixa::class)->create(['filial_id' => $this->branch->id, 'vrSaldo' => 1000]);

        $data = $this->postJson(route('dashboard.indicadores'), ['dt_inicio' => $start, 'dt_fim' => $end, 'filial_id' => $this->branch->id])
            ->assertStatus(JsonResponse::HTTP_OK)
            ->assertJsonStructure(['data' => [
                'periodo' => ['inicio', 'fim', 'anterior_inicio', 'anterior_fim'],
                'agendamentos' => ['total', 'taxa_cancelamento', 'taxa_conclusao', 'hoje', 'proximos_7_dias', 'por_dia', 'por_tipo', 'por_profissional', 'proximos'],
                'atendimentos' => ['concluidas', 'valor_concluidas', 'abertas', 'ticket_medio'],
                'recebimentos' => ['valor', 'quantidade', 'ticket_medio', 'valor_periodo_anterior', 'por_forma_pagamento'],
                'contas_receber' => ['valor', 'vencido_valor', 'a_vencer_7_dias', 'inadimplencia'],
                'contas_pagar' => ['valor', 'vencido_valor', 'vence_hoje', 'pago_periodo', 'por_categoria', 'proximos_vencimentos'],
                'fluxo_caixa' => ['saldo_caixas', 'resultado_periodo', 'mensal'],
            ]])
            ->json('data');

        $this->assertEqualsWithDelta(150, $data['contas_receber']['valor'], 0.001);
        $this->assertEqualsWithDelta(100, $data['contas_receber']['vencido_valor'], 0.001);
        $this->assertEqualsWithDelta(50, $data['contas_receber']['a_vencer_7_dias'], 0.001);
        $this->assertEqualsWithDelta(66.7, $data['contas_receber']['inadimplencia'], 0.001);

        $this->assertEqualsWithDelta(80, $data['recebimentos']['valor'], 0.001);
        $this->assertSame(1, $data['recebimentos']['quantidade']);

        $this->assertEqualsWithDelta(200, $data['contas_pagar']['valor'], 0.001);
        $this->assertEqualsWithDelta(200, $data['contas_pagar']['vence_hoje'], 0.001);
        $this->assertEqualsWithDelta(0, $data['contas_pagar']['vencido_valor'], 0.001);
        $this->assertEqualsWithDelta(30, $data['contas_pagar']['pago_periodo'], 0.001);
        $this->assertSame('impostos', $data['contas_pagar']['por_categoria'][0]['categoria']);
        $this->assertCount(1, $data['contas_pagar']['proximos_vencimentos']);

        $this->assertEqualsWithDelta(1000, $data['fluxo_caixa']['saldo_caixas'], 0.001);
        $this->assertEqualsWithDelta(50, $data['fluxo_caixa']['resultado_periodo'], 0.001);
        $this->assertCount(6, $data['fluxo_caixa']['mensal']);

        $currentMonth = collect($data['fluxo_caixa']['mensal'])->firstWhere('mes', date('Y-m'));
        $this->assertEqualsWithDelta(80, $currentMonth['recebido'], 0.001);
        $this->assertEqualsWithDelta(30, $currentMonth['pago'], 0.001);
    }

    public function testReturnsAppointmentIndicators()
    {
        $today = date('Y-m-d');
        $professional = factory(Profissional::class)->create();
        $client = factory(Pessoa::class)->create();

        foreach (['finalizado', 'finalizado', 'pendente', 'cancelado'] as $status) {
            $this->appointment($client, $professional, $today, $status);
        }

        $data = $this->getJson(route('dashboard.indicadores', ['dt_inicio' => $today, 'dt_fim' => $today, 'filial_id' => $this->branch->id]))
            ->assertStatus(JsonResponse::HTTP_OK)
            ->json('data.agendamentos');

        $this->assertSame(4, $data['total']);
        $this->assertSame(2, $data['finalizados']);
        $this->assertSame(1, $data['cancelados']);
        $this->assertEqualsWithDelta(25.0, $data['taxa_cancelamento'], 0.001);
        $this->assertEqualsWithDelta(66.7, $data['taxa_conclusao'], 0.001);
        $this->assertSame(3, $data['hoje']);
        $this->assertSame(3, $data['por_profissional'][0]['total']);
        $this->assertCount(1, $data['proximos']);
        $this->assertSame([['data' => $today, 'total' => 3]], $data['por_dia']);
    }

    public function testValidatesThePeriod()
    {
        $this->postJson(route('dashboard.indicadores'), ['dt_inicio' => '2026-05-10', 'dt_fim' => '2026-05-01'])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['dt_fim']);

        $this->postJson(route('dashboard.indicadores'), ['dt_inicio' => '2024-01-01', 'dt_fim' => '2026-01-01'])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['dt_fim']);
    }

    public function testExternalUsersCannotSeeTheIndicators()
    {
        Passport::actingAs(factory(User::class)->create(['type' => 'external']));

        $this->getJson(route('dashboard.indicadores'))
            ->assertStatus(JsonResponse::HTTP_FORBIDDEN);
    }

    private function appointment(Pessoa $client, Profissional $professional, string $date, string $status): void
    {
        DB::table('atendimentos')->insert([
            'name' => 'Atendimento',
            'pessoa_id' => $client->id,
            'profissional_id' => $professional->id,
            'filial_id' => $this->branch->id,
            'user_id' => User::first()->id,
            'tipo' => 'consulta',
            'status' => $status,
            'dt_inicio' => $date,
            'hr_inicio' => '23:59:00',
            'active' => 'yes',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
