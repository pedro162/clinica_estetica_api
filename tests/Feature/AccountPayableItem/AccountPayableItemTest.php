<?php

namespace Tests\Feature\AccountPayableItem;

use App\Caixa;
use App\ContaPagar;
use App\ContaPagarItem;
use App\FinanceiroMovimentacoe;
use App\User;
use Illuminate\Http\JsonResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Pagamentos do contas a pagar: programação, baixa no caixa, estorno e exclusão.
 */
class AccountPayableItemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Passport::actingAs(factory(User::class)->create());
    }

    public function testScheduleAndPayAPayment()
    {
        $accountPayable = $this->openAccountPayable(100);
        $cashier = $this->cashier(500);

        $itemId = $this->postJson(route('pagar.item.store'), [
            'conta_pagar_id' => $accountPayable->id,
            'vrBruto' => 60,
            'dtPagamento' => '2026-12-20',
        ])->assertStatus(JsonResponse::HTTP_CREATED)
            ->assertJsonPath('data.status', 'aberto')
            ->json('data.id');

        $this->putJson(route('pagar.item.baixar', ['id' => $itemId]), ['caixa_id' => $cashier->id])
            ->assertStatus(JsonResponse::HTTP_OK)
            ->assertJsonPath('data.status', 'pago');

        $item = ContaPagarItem::findOrFail($itemId);

        $this->assertNotNull($item->dtBaixa);
        $this->assertNotNull($item->rashBaixa);
        $this->assertSame($cashier->id, (int) $item->caixa_id);
        $this->assertEqualsWithDelta(440, (float) $cashier->refresh()->vrSaldo, 0.001);
        $this->assertEqualsWithDelta(40, $accountPayable->refresh()->saldoPrincipal(), 0.001);
        $this->assertSame('aberto', $accountPayable->status);

        $this->assertTrue(FinanceiroMovimentacoe::where('sub_referencia', 'conta_pagar_items')
            ->where('sub_referencia_id', $itemId)->where('tp_movimentacao', 'negativa')->exists());

        // Pagamento já baixado não pode ser baixado de novo (nem sair duas vezes do caixa).
        $this->putJson(route('pagar.item.baixar', ['id' => $itemId]), ['caixa_id' => $cashier->id])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertEqualsWithDelta(440, (float) $cashier->refresh()->vrSaldo, 0.001);
    }

    public function testScheduledPaymentsCannotExceedTheBalance()
    {
        $accountPayable = $this->openAccountPayable(100);

        $this->postJson(route('pagar.item.store'), ['conta_pagar_id' => $accountPayable->id, 'vrBruto' => 80])
            ->assertStatus(JsonResponse::HTTP_CREATED);

        $this->postJson(route('pagar.item.store'), ['conta_pagar_id' => $accountPayable->id, 'vrBruto' => 30])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST)
            ->assertJsonPath('message', __('account_payable.available_balance', ['balance' => '20,00']));
    }

    public function testReverseReturnsTheValueToTheCashierAndReopensTheAccount()
    {
        $accountPayable = $this->openAccountPayable(100);
        $cashier = $this->cashier(500);

        $this->postJson(route('pagar.baixar', ['id' => $accountPayable->id]), [
            'caixa_id' => $cashier->id,
            'vr_pago' => 100,
            'vr_juros' => 10,
            'ds_observacao' => 'Pagamento total',
        ])->assertStatus(JsonResponse::HTTP_OK);

        $this->assertSame('pago', $accountPayable->refresh()->status);
        $this->assertEqualsWithDelta(390, (float) $cashier->refresh()->vrSaldo, 0.001);

        $item = ContaPagarItem::where('conta_pagar_id', $accountPayable->id)->firstOrFail();

        $this->putJson(route('pagar.item.estornar', ['id' => $item->id]), [
            'caixa_id' => $cashier->id,
            'descricao' => 'Pagamento lançado em duplicidade',
        ])->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $item->refresh();
        $accountPayable->refresh();

        $this->assertSame('aberto', $item->status);
        $this->assertNull($item->dtBaixa);
        $this->assertSame('Pagamento lançado em duplicidade', $item->ds_estorno);
        $this->assertSame('aberto', $accountPayable->status);
        $this->assertEqualsWithDelta(0, (float) $accountPayable->vrPago, 0.001);
        $this->assertEqualsWithDelta(0, (float) $accountPayable->vrJuros, 0.001);
        $this->assertEqualsWithDelta(500, (float) $cashier->refresh()->vrSaldo, 0.001);

        $movements = FinanceiroMovimentacoe::where('sub_referencia', 'conta_pagar_items')->where('sub_referencia_id', $item->id)->get();

        $this->assertCount(2, $movements);
        $this->assertTrue($movements->every(fn ($movement) => $movement->estornado === 'yes'));
        $this->assertEqualsWithDelta(0, $movements->sum('vr_movimentacao'), 0.001);

        // O pagamento estornado volta a ficar programado e pode ser baixado novamente.
        $this->putJson(route('pagar.item.baixar', ['id' => $item->id]), ['caixa_id' => $cashier->id])
            ->assertStatus(JsonResponse::HTTP_OK);

        $this->assertSame('pago', $accountPayable->refresh()->status);
        $this->assertEqualsWithDelta(390, (float) $cashier->refresh()->vrSaldo, 0.001);
    }

    public function testOpenPaymentCannotBeReversed()
    {
        $item = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $this->openAccountPayable(100)->id]);

        $this->putJson(route('pagar.item.estornar', ['id' => $item->id]), [
            'caixa_id' => $this->cashier(0)->id,
            'descricao' => 'Estorno indevido',
        ])->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testReverseRequiresCashierAndReason()
    {
        $item = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $this->openAccountPayable(100)->id]);

        $this->putJson(route('pagar.item.estornar', ['id' => $item->id]), [])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['caixa_id', 'descricao']);
    }

    public function testOnlyOpenPaymentsCanBeDeleted()
    {
        $accountPayable = $this->openAccountPayable(100);
        $open = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $accountPayable->id, 'vrLiquido' => 10, 'vrBruto' => 10]);
        $paid = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $accountPayable->id, 'status' => 'pago']);

        $this->deleteJson(route('pagar.item.destroy', ['id' => $open->id]))
            ->assertStatus(JsonResponse::HTTP_NO_CONTENT);
        $this->assertSoftDeleted('conta_pagar_items', ['id' => $open->id]);

        $this->deleteJson(route('pagar.item.destroy', ['id' => $paid->id]))
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
        $this->assertNotSoftDeleted('conta_pagar_items', ['id' => $paid->id]);
    }

    public function testUpdateChangesOnlyDescriptiveData()
    {
        $item = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $this->openAccountPayable(100)->id, 'vrLiquido' => 50, 'vrBruto' => 50]);

        $this->putJson(route('pagar.item.update', ['id' => $item->id]), [
            'documento' => 'BOLETO-1',
            'dtPagamento' => '2026-12-31',
            'vrLiquido' => 1,
            'status' => 'pago',
        ])->assertStatus(JsonResponse::HTTP_NO_CONTENT);

        $item->refresh();

        $this->assertSame('BOLETO-1', $item->documento);
        $this->assertStringStartsWith('2026-12-31', (string) $item->dtPagamento);
        $this->assertEqualsWithDelta(50, (float) $item->vrLiquido, 0.001);
        $this->assertSame('aberto', $item->status);

        $item->update(['status' => 'pago']);

        $this->putJson(route('pagar.item.update', ['id' => $item->id]), ['dtPagamento' => '2027-01-05'])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testListFiltersByAccountPayableAndStatus()
    {
        $accountPayable = $this->openAccountPayable(100);
        $open = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $accountPayable->id]);
        $paid = factory(ContaPagarItem::class)->create(['conta_pagar_id' => $accountPayable->id, 'status' => 'pago']);

        $rows = collect($this->postJson(route('pagar.item.index'), ['conta_pagar_id' => $accountPayable->id, 'usePaginate' => 1])
            ->assertStatus(JsonResponse::HTTP_OK)
            ->json('data.data.data'));

        $this->assertEqualsCanonicalizing([$open->id, $paid->id], $rows->pluck('id')->all());
        $this->assertSame($accountPayable->pessoa_id, $rows->first()['conta_pagar']['pessoa']['id']);

        $paidRows = collect($this->postJson(route('pagar.item.index'), ['conta_pagar_id' => $accountPayable->id, 'status' => 'pago'])
            ->json('data.data'));

        $this->assertSame([$paid->id], $paidRows->pluck('id')->all());
    }

    public function testShowReturns404ForUnknownPayment()
    {
        $this->getJson(route('pagar.item.show', ['id' => 999999999]))
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    private function openAccountPayable(float $amount): ContaPagar
    {
        return factory(ContaPagar::class)->create(['vrBruto' => $amount, 'vrLiquido' => $amount, 'status' => 'aberto']);
    }

    private function cashier(float $balance): Caixa
    {
        return factory(Caixa::class)->create(['vrSaldo' => $balance, 'tpSaldo' => 'positivo', 'status_bloqueio' => 'liberado']);
    }
}
