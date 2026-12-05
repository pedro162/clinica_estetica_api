<?php

namespace Tests\Feature\AccountReceivable;

use App\Caixa;
use App\ContaReceber;
use App\ContaReceberItem;
use App\FormaPagamento;
use App\OperadorFinanceiro;
use App\PlanoPagamento;
use App\User;
use Illuminate\Http\JsonResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Regras de negócio do contas a receber: parcelamento, baixa com juros/desconto,
 * baixa e estorno de parcela.
 */
class AccountReceivableRulesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Passport::actingAs(factory(User::class)->create());
    }

    public function testCreateSplitsValueByPaymentPlanInstallmentsWithoutLosingCents()
    {
        [$paymentMethod, $paymentPlan, $financialOperator] = $this->paymentSetup(['qtdParcelas' => 3]);
        $data = factory(ContaReceber::class)->make()->toArray();

        $data['vrBruto'] = 100;
        $data['vrLiquido'] = 100;
        $data['forma_pagamento_id'] = $paymentMethod->id;
        $data['plano_pagamento_id'] = $paymentPlan->id;
        $data['operador_financeiro_id'] = $financialOperator->id;

        $response = $this->postJson(route('receber.store'), $data)
            ->assertStatus(JsonResponse::HTTP_CREATED);

        $installments = collect($response->json('data.data'));

        $this->assertCount(3, $installments);
        $this->assertEqualsWithDelta(100, $installments->sum('vrLiquido'), 0.001);
        $this->assertEqualsWithDelta(33.34, (float) $installments->first()['vrLiquido'], 0.001);
    }

    public function testCreateRequiresPersonValueAndPaymentData()
    {
        $this->postJson(route('receber.store'), [])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['pessoa_id', 'filial_id', 'vrBruto', 'forma_pagamento_id', 'plano_pagamento_id']);
    }

    public function testPayOffWithInterestSettlesTheAccount()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $cash = factory(Caixa::class)->create();

        $this->postJson(route('receber.baixar', ['id' => $accountReceivable->id]), [
            'caixa_id' => $cash->id,
            'ds_observacao' => 'Recebimento com juros',
            'vr_pago' => 100,
            'vr_juros' => 10,
            'vr_final' => 110,
        ])->assertStatus(JsonResponse::HTTP_OK);

        $accountReceivable->refresh();

        $this->assertEquals('pago', $accountReceivable->status);
        $this->assertEqualsWithDelta(110, (float) $accountReceivable->vrPago, 0.001);
        $this->assertEqualsWithDelta(0, $accountReceivable->saldoPrincipal(), 0.001);
        $this->assertEqualsWithDelta(110, (float) $cash->refresh()->vrSaldo, 0.001);

        // A baixa gera uma única parcela, mesmo que o plano tenha várias.
        $this->assertEquals(1, ContaReceberItem::where('conta_receber_id', $accountReceivable->id)->count());
    }

    public function testPayOffWithDiscountSettlesTheAccount()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $cash = factory(Caixa::class)->create();

        $this->postJson(route('receber.baixar', ['id' => $accountReceivable->id]), [
            'caixa_id' => $cash->id,
            'ds_observacao' => 'Recebimento com desconto',
            'vr_pago' => 100,
            'vr_desconto' => 10,
            'vr_final' => 90,
        ])->assertStatus(JsonResponse::HTTP_OK);

        $accountReceivable->refresh();

        $this->assertEquals('pago', $accountReceivable->status);
        $this->assertEqualsWithDelta(0, $accountReceivable->saldoPrincipal(), 0.001);
        $this->assertEqualsWithDelta(90, (float) $cash->refresh()->vrSaldo, 0.001);
    }

    public function testPartialPayOffKeepsTheAccountOpen()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $cash = factory(Caixa::class)->create();

        $this->postJson(route('receber.baixar', ['id' => $accountReceivable->id]), [
            'caixa_id' => $cash->id,
            'ds_observacao' => 'Recebimento parcial',
            'vr_pago' => 40,
            'vr_final' => 40,
        ])->assertStatus(JsonResponse::HTTP_OK);

        $accountReceivable->refresh();

        $this->assertEquals('aberto', $accountReceivable->status);
        $this->assertEqualsWithDelta(60, $accountReceivable->saldoPrincipal(), 0.001);
    }

    public function testPayOffAboveBalanceIsRejected()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $cash = factory(Caixa::class)->create();

        $this->postJson(route('receber.baixar', ['id' => $accountReceivable->id]), [
            'caixa_id' => $cash->id,
            'ds_observacao' => 'Recebimento maior que o saldo',
            'vr_pago' => 150,
            'vr_final' => 150,
        ])->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEqualsWithDelta(0, (float) $cash->refresh()->vrSaldo, 0.001);
    }

    public function testItemPayOffSettlesItemAndHeaderAndCannotBeRepeated()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $item = $this->openItem($accountReceivable, 100);
        $cash = factory(Caixa::class)->create();

        $this->putJson(route('receber.item.baixar', ['id' => $item->id]), ['caixa_id' => $cash->id])
            ->assertStatus(JsonResponse::HTTP_OK);

        $this->assertEquals('pago', $item->refresh()->status);
        $this->assertNotNull($item->dtPagamento);
        $this->assertEquals($cash->id, $item->caixa_id);
        $this->assertEquals('pago', $accountReceivable->refresh()->status);
        $this->assertEqualsWithDelta(100, (float) $cash->refresh()->vrSaldo, 0.001);

        // Uma parcela já paga não pode ser baixada de novo (nem somar de novo no caixa).
        $this->putJson(route('receber.item.baixar', ['id' => $item->id]), ['caixa_id' => $cash->id])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEqualsWithDelta(100, (float) $cash->refresh()->vrSaldo, 0.001);
    }

    public function testItemPayOffIntoBlockedCashierIsRejected()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $item = $this->openItem($accountReceivable, 100);
        $cash = factory(Caixa::class)->create(['status_bloqueio' => 'bloqueado']);

        $this->putJson(route('receber.item.baixar', ['id' => $item->id]), ['caixa_id' => $cash->id])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEquals('aberto', $item->refresh()->status);
    }

    public function testReverseItemReturnsValueAndReopensAccount()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $item = $this->openItem($accountReceivable, 100);
        $cash = factory(Caixa::class)->create();

        $this->putJson(route('receber.item.baixar', ['id' => $item->id]), ['caixa_id' => $cash->id])
            ->assertStatus(JsonResponse::HTTP_OK);

        $this->putJson(route('receber.item.estornar', ['id' => $item->id]), [
            'caixa_id' => $cash->id,
            'descricao' => 'Estorno de teste',
        ])->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $this->assertEquals('aberto', $item->refresh()->status);
        $this->assertEquals('aberto', $accountReceivable->refresh()->status);
        $this->assertEqualsWithDelta(0, (float) $accountReceivable->vrPago, 0.001);
        $this->assertEqualsWithDelta(0, (float) $cash->refresh()->vrSaldo, 0.001);
    }

    public function testReverseOpenItemIsRejected()
    {
        $accountReceivable = $this->openAccountReceivable(100);
        $item = $this->openItem($accountReceivable, 100);
        $cash = factory(Caixa::class)->create();

        $this->putJson(route('receber.item.estornar', ['id' => $item->id]), [
            'caixa_id' => $cash->id,
            'descricao' => 'Estorno indevido',
        ])->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEqualsWithDelta(0, (float) $cash->refresh()->vrSaldo, 0.001);
    }

    public function testUpdateDoesNotChangeSettlementFields()
    {
        $accountReceivable = $this->openAccountReceivable(100);

        $this->putJson(route('receber.update', ['id' => $accountReceivable->id]), [
            'descricao' => 'Nova descrição',
            'vrPago' => 100,
            'status' => 'pago',
        ])->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $accountReceivable->refresh();

        $this->assertEquals('Nova descrição', $accountReceivable->descricao);
        $this->assertEquals('aberto', $accountReceivable->status);
        $this->assertEqualsWithDelta(0, (float) $accountReceivable->vrPago, 0.001);
    }

    private function paymentSetup(array $planAttributes = []): array
    {
        $paymentMethod = factory(FormaPagamento::class)->create(['tipo' => 'dinheiro']);
        $paymentPlan = factory(PlanoPagamento::class)->create($planAttributes);
        $financialOperator = factory(OperadorFinanceiro::class)->create();
        $userId = factory(User::class)->create()->id;

        $paymentMethod->planoPagamento()->attach($paymentPlan->id, ['user_id' => $userId, 'active' => 'yes']);
        $paymentMethod->operadorFinanceiro()->attach($financialOperator->id, ['user_id' => $userId, 'active' => 'yes']);

        return [$paymentMethod, $paymentPlan, $financialOperator];
    }

    private function openAccountReceivable(float $value): ContaReceber
    {
        [$paymentMethod, $paymentPlan, $financialOperator] = $this->paymentSetup();

        return factory(ContaReceber::class)->create([
            'vrBruto' => $value,
            'vrLiquido' => $value,
            'forma_pagamento_id' => $paymentMethod->id,
            'plano_pagamento_id' => $paymentPlan->id,
            'operador_financeiro_id' => $financialOperator->id,
            'status' => 'aberto',
        ]);
    }

    private function openItem(ContaReceber $accountReceivable, float $value): ContaReceberItem
    {
        return factory(ContaReceberItem::class)->create([
            'conta_receber_id' => $accountReceivable->id,
            'vrBruto' => $value,
            'vrLiquido' => $value,
            'forma_pagamentos_id' => $accountReceivable->forma_pagamento_id,
            'plano_pagamento_id' => $accountReceivable->plano_pagamento_id,
            'operador_financeiro_id' => $accountReceivable->operador_financeiro_id,
            'caixa_id' => null,
            'status' => 'aberto',
        ]);
    }
}
