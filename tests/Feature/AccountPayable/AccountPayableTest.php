<?php

namespace Tests\Feature\AccountPayable;

use App\Caixa;
use App\ContaPagar;
use App\ContaPagarItem;
use App\FinanceiroMovimentacoe;
use App\Filial;
use App\FormaPagamento;
use App\OperadorFinanceiro;
use App\Pessoa;
use App\PlanoPagamento;
use App\User;
use Illuminate\Http\JsonResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contas a pagar: lançamento parcelado, listagem/filtros, pagamento (saída de caixa),
 * alteração e exclusão.
 */
class AccountPayableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Passport::actingAs(factory(User::class)->create());
    }

    public function testCreateSplitsAmountByPaymentPlanInstallments()
    {
        $payload = $this->payload(['vrLiquido' => 100, 'dtVencimento' => '2026-01-10'], ['qtdParcelas' => 3, 'qtdDiasIntervaloParcelas' => 30]);

        $response = $this->postJson(route('pagar.store'), $payload)
            ->assertStatus(JsonResponse::HTTP_CREATED)
            ->assertJsonPath('success', true);

        $installments = collect($response->json('data.data'));

        $this->assertCount(3, $installments);
        $this->assertEqualsWithDelta(100, $installments->sum('vrLiquido'), 0.001);
        $this->assertEqualsWithDelta(33.34, (float) $installments[0]['vrLiquido'], 0.001);
        $this->assertSame(['2026-01-10', '2026-02-09', '2026-03-11'], $installments->pluck('dtVencimento')->map(fn ($date) => substr($date, 0, 10))->all());
        $this->assertStringContainsString('1/3', $installments[0]['descricao']);
        $this->assertTrue($installments->every(fn ($row) => $row['status'] === 'aberto' && $row['categoria'] === 'aluguel'));
    }

    public function testCreateRequiresSupplierBranchCategoryAmountAndPaymentData()
    {
        $this->postJson(route('pagar.store'), [])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([
                'pessoa_id', 'filial_id', 'categoria', 'descricao', 'dtVencimento',
                'vrLiquido', 'forma_pagamento_id', 'plano_pagamento_id',
            ]);
    }

    public function testCreateRejectsUnknownCategoryAndNonPositiveAmount()
    {
        $this->postJson(route('pagar.store'), $this->payload(['categoria' => 'viagem', 'vrLiquido' => 0]))
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['categoria', 'vrLiquido']);
    }

    public function testCreateRejectsPaymentPlanNotLinkedToPaymentMethod()
    {
        $payload = $this->payload();
        $payload['plano_pagamento_id'] = factory(PlanoPagamento::class)->create()->id;

        $this->postJson(route('pagar.store'), $payload)
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testCreateWithCashierRegistersPaymentImmediately()
    {
        $cashier = $this->cashier(500);

        $response = $this->postJson(route('pagar.store'), $this->payload(['vrLiquido' => 120, 'caixa_id' => $cashier->id], ['qtdParcelas' => 4]))
            ->assertStatus(JsonResponse::HTTP_CREATED);

        $records = collect($response->json('data.data'));

        $this->assertCount(1, $records);
        $this->assertSame('pago', $records[0]['status']);
        $this->assertEqualsWithDelta(380, (float) $cashier->refresh()->vrSaldo, 0.001);
    }

    public function testListReturnsOpenBalanceAndFiltersByStatusCategoryAndOverdue()
    {
        $supplier = factory(Pessoa::class)->create();
        $overdue = factory(ContaPagar::class)->create(['pessoa_id' => $supplier->id, 'categoria' => 'impostos', 'dtVencimento' => date('Y-m-d', strtotime('-5 days')), 'vrLiquido' => 80]);
        $future = factory(ContaPagar::class)->create(['pessoa_id' => $supplier->id, 'categoria' => 'marketing', 'dtVencimento' => date('Y-m-d', strtotime('+5 days'))]);
        $paid = factory(ContaPagar::class)->create(['pessoa_id' => $supplier->id, 'status' => 'pago', 'vrPago' => 50, 'vrLiquido' => 50]);

        $rows = collect($this->postJson(route('pagar.index'), ['pessoa_id' => $supplier->id, 'usePaginate' => 1])
            ->assertStatus(JsonResponse::HTTP_OK)
            ->json('data.data.data'));

        $this->assertEqualsCanonicalizing([$overdue->id, $future->id, $paid->id], $rows->pluck('id')->all());
        $this->assertEqualsWithDelta(80, (float) $rows->firstWhere('id', $overdue->id)['vrAberto'], 0.001);
        $this->assertEqualsWithDelta(0, (float) $rows->firstWhere('id', $paid->id)['vrAberto'], 0.001);

        $this->assertSame([$overdue->id], $this->ids(['pessoa_id' => $supplier->id, 'vencido' => 'yes']));
        $this->assertSame([$future->id], $this->ids(['pessoa_id' => $supplier->id, 'categoria' => 'marketing']));
        $this->assertSame([$paid->id], $this->ids(['pessoa_id' => $supplier->id, 'status' => 'pago']));
    }

    public function testListRejectsInvalidPeriodFilter()
    {
        $this->postJson(route('pagar.index'), ['dt_exercicio' => '2026-01-01'])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['dt_exercicio']);
    }

    public function testShowReturnsRelationsAnd404ForUnknownRecord()
    {
        $record = factory(ContaPagar::class)->create();

        $this->getJson(route('pagar.show', ['id' => $record->id]))
            ->assertStatus(JsonResponse::HTTP_OK)
            ->assertJsonPath('data.id', $record->id)
            ->assertJsonStructure(['data' => ['pessoa', 'filial', 'forma_pagamento', 'plano_pagamento']]);

        $this->getJson(route('pagar.show', ['id' => 999999999]))
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testPayOffWithInterestFineAndDiscountSettlesTheAccount()
    {
        $record = $this->openAccountPayable(100);
        $cashier = $this->cashier(1000);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), [
            'caixa_id' => $cashier->id,
            'vr_pago' => 100,
            'vr_juros' => 5,
            'vr_multa' => 2,
            'vr_desconto' => 3,
            'ds_observacao' => 'Pagamento com encargos',
        ])->assertStatus(JsonResponse::HTTP_OK)
            ->assertJsonPath('data.status', 'pago');

        $record->refresh();

        $this->assertEqualsWithDelta(104, (float) $record->vrPago, 0.001);
        $this->assertEqualsWithDelta(0, $record->saldoPrincipal(), 0.001);
        $this->assertEqualsWithDelta(896, (float) $cashier->refresh()->vrSaldo, 0.001);

        $item = ContaPagarItem::where('conta_pagar_id', $record->id)->firstOrFail();
        $movement = FinanceiroMovimentacoe::where('sub_referencia', 'conta_pagar_items')->where('sub_referencia_id', $item->id)->firstOrFail();

        $this->assertSame('pago', $item->status);
        $this->assertSame('negativa', $movement->tp_movimentacao);
        $this->assertEqualsWithDelta(-104, (float) $movement->vr_movimentacao, 0.001);
        $this->assertEqualsWithDelta(896, (float) $movement->vr_saldo, 0.001);
    }

    public function testPartialPayOffKeepsTheAccountOpen()
    {
        $record = $this->openAccountPayable(100);
        $cashier = $this->cashier(1000);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), [
            'caixa_id' => $cashier->id,
            'vr_pago' => 40,
            'ds_observacao' => 'Pagamento parcial',
        ])->assertStatus(JsonResponse::HTTP_OK);

        $record->refresh();

        $this->assertSame('aberto', $record->status);
        $this->assertEqualsWithDelta(60, $record->saldoPrincipal(), 0.001);
    }

    public function testPayOffAboveBalanceIsRejected()
    {
        $record = $this->openAccountPayable(100);
        $cashier = $this->cashier(1000);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), [
            'caixa_id' => $cashier->id,
            'vr_pago' => 150,
            'ds_observacao' => 'Pagamento maior que o saldo',
        ])->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEqualsWithDelta(1000, (float) $cashier->refresh()->vrSaldo, 0.001);
        $this->assertSame(0, ContaPagarItem::where('conta_pagar_id', $record->id)->count());
    }

    public function testPayOffRequiresEnoughCashierBalanceUnlessNegativeBalanceIsAllowed()
    {
        $record = $this->openAccountPayable(100);
        $cashier = $this->cashier(50);
        $payload = ['caixa_id' => $cashier->id, 'vr_pago' => 100, 'ds_observacao' => 'Saldo insuficiente'];

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), $payload)
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEqualsWithDelta(50, (float) $cashier->refresh()->vrSaldo, 0.001);

        $cashier->update(['tpSaldo' => 'negativo']);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), $payload)
            ->assertStatus(JsonResponse::HTTP_OK);

        $this->assertEqualsWithDelta(-50, (float) $cashier->refresh()->vrSaldo, 0.001);
    }

    public function testPayOffFromBlockedCashierIsRejected()
    {
        $record = $this->openAccountPayable(100);
        $cashier = $this->cashier(1000, ['status_bloqueio' => 'bloqueado']);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), [
            'caixa_id' => $cashier->id,
            'vr_pago' => 100,
            'ds_observacao' => 'Caixa bloqueado',
        ])->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertSame('aberto', $record->refresh()->status);
    }

    public function testPayOffRequiresCashierAndNote()
    {
        $record = $this->openAccountPayable(100);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), ['vr_pago' => 10])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['caixa_id', 'ds_observacao']);
    }

    public function testUpdateChangesDataButLocksValuesAfterAPayment()
    {
        $record = $this->openAccountPayable(100);

        $this->putJson(route('pagar.update', ['id' => $record->id]), [
            'descricao' => 'Aluguel de dezembro',
            'categoria' => 'aluguel',
            'vrLiquido' => 120,
            'status' => 'pago',
            'vrPago' => 120,
        ])->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $record->refresh();

        $this->assertSame('Aluguel de dezembro', $record->descricao);
        $this->assertSame('aluguel', $record->categoria);
        $this->assertEqualsWithDelta(120, (float) $record->vrLiquido, 0.001);
        $this->assertEqualsWithDelta(120, (float) $record->vrBruto, 0.001);
        $this->assertSame('aberto', $record->status);
        $this->assertEqualsWithDelta(0, (float) $record->vrPago, 0.001);

        $this->postJson(route('pagar.baixar', ['id' => $record->id]), [
            'caixa_id' => $this->cashier(1000)->id,
            'vr_pago' => 20,
            'ds_observacao' => 'Parcial',
        ])->assertStatus(JsonResponse::HTTP_OK);

        $this->putJson(route('pagar.update', ['id' => $record->id]), ['vrLiquido' => 300])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->putJson(route('pagar.update', ['id' => $record->id]), ['documento' => 'NF-123'])
            ->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $this->assertEqualsWithDelta(120, (float) $record->refresh()->vrLiquido, 0.001);
        $this->assertSame('NF-123', $record->documento);
    }

    public function testPaidAccountCannotBeUpdated()
    {
        $record = factory(ContaPagar::class)->create(['status' => 'pago', 'vrPago' => 100, 'vrLiquido' => 100]);

        $this->putJson(route('pagar.update', ['id' => $record->id]), ['descricao' => 'Nova descrição'])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testDestroyOnlyAccountsWithoutPayments()
    {
        $open = $this->openAccountPayable(100);
        $scheduled = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $open->id, 'vrLiquido' => 30, 'vrBruto' => 30]);

        $this->deleteJson(route('pagar.destroy', ['id' => $open->id]))
            ->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $this->assertSoftDeleted('conta_pagars', ['id' => $open->id]);
        $this->assertSoftDeleted('conta_pagar_items', ['id' => $scheduled->id]);

        $withPayment = $this->openAccountPayable(100);
        $this->postJson(route('pagar.baixar', ['id' => $withPayment->id]), [
            'caixa_id' => $this->cashier(1000)->id,
            'vr_pago' => 10,
            'ds_observacao' => 'Parcial',
        ])->assertStatus(JsonResponse::HTTP_OK);

        $this->deleteJson(route('pagar.destroy', ['id' => $withPayment->id]))
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertNotSoftDeleted('conta_pagars', ['id' => $withPayment->id]);
    }

    public function testMessagesFollowTheRequestedLanguage()
    {
        $record = factory(ContaPagar::class)->create(['status' => 'pago', 'vrPago' => 10, 'vrLiquido' => 10]);

        $this->withHeaders(['Accept-Language' => ''])
            ->putJson(route('pagar.update', ['id' => $record->id]), ['descricao' => 'Teste'])
            ->assertJsonPath('message', 'Somente contas a pagar em aberto podem ser alterados (situação atual: Pago).');

        $this->withHeaders(['Accept-Language' => 'en'])
            ->putJson(route('pagar.update', ['id' => $record->id]), ['descricao' => 'Test'])
            ->assertJsonPath('message', 'Only open accounts payable can be changed (current status: Paid).');
    }

    private function ids(array $filters): array
    {
        return collect($this->postJson(route('pagar.index'), $filters)->assertStatus(JsonResponse::HTTP_OK)->json('data.data'))
            ->pluck('id')->sort()->values()->all();
    }

    private function payload(array $overrides = [], array $planAttributes = []): array
    {
        $paymentMethod = factory(FormaPagamento::class)->create(['tipo' => 'boleto']);
        $paymentPlan = factory(PlanoPagamento::class)->create(array_merge(['qtdParcelas' => 1], $planAttributes));
        $userId = factory(User::class)->create()->id;

        $paymentMethod->planoPagamento()->attach($paymentPlan->id, ['user_id' => $userId, 'active' => 'yes']);

        return array_merge([
            'pessoa_id' => factory(Pessoa::class)->create()->id,
            'filial_id' => Filial::first() ? Filial::first()->id : factory(Filial::class)->create()->id,
            'categoria' => 'aluguel',
            'descricao' => 'Aluguel da sala',
            'documento' => 'NF-001',
            'dtVencimento' => date('Y-m-d', strtotime('+10 days')),
            'vrLiquido' => 100,
            'forma_pagamento_id' => $paymentMethod->id,
            'plano_pagamento_id' => $paymentPlan->id,
        ], $overrides);
    }

    private function openAccountPayable(float $amount): ContaPagar
    {
        return factory(ContaPagar::class)->create([
            'vrBruto' => $amount,
            'vrLiquido' => $amount,
            'status' => 'aberto',
            'operador_financeiro_id' => factory(OperadorFinanceiro::class)->create()->id,
        ]);
    }

    private function cashier(float $balance, array $attributes = []): Caixa
    {
        return factory(Caixa::class)->create(array_merge(['vrSaldo' => $balance, 'tpSaldo' => 'positivo'], $attributes));
    }
}
