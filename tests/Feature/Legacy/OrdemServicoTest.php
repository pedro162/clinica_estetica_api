<?php

namespace Tests\Feature\Legacy;

use App\Filial;
use App\MotivoCancelamentoOrdemServico;
use App\OrdemServico;
use App\Pessoa;
use App\Profissional;
use App\Rca;
use App\Servico;
use App\ServicoItem;
use App\User;
use Illuminate\Http\JsonResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Fluxo da ordem de serviço pelas rotas legadas usadas pelo frontend (/api/ordem/servico/*).
 * Erros de negócio desses endpoints respondem 404 com a mensagem em "mensagem".
 */
class OrdemServicoTest extends TestCase
{
    private User $user;

    private Pessoa $cliente;

    private Profissional $profissional;

    private Filial $filial;

    private Rca $rca;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = factory(User::class)->create();
        $this->user->pessoa_id = factory(Pessoa::class)->create()->id;
        $this->user->save();
        Passport::actingAs($this->user->refresh());

        $this->cliente = factory(Pessoa::class)->create(['active' => 'yes']);
        $this->filial = factory(Filial::class)->create();
        $this->profissional = factory(Profissional::class)->create(['active' => 'yes', 'filial_id' => $this->filial->id]);
        $this->rca = Rca::factory()->create(['active' => 'yes']);
    }

    private function identification(): array
    {
        return [
            'pessoa_id' => $this->cliente->id,
            'profissional_id' => $this->profissional->id,
            'filial_id' => $this->filial->id,
            'rca_id' => $this->rca->id,
        ];
    }

    private function createWorkOrder(): OrdemServico
    {
        $response = $this->postJson('/api/ordem/servico/store', $this->identification())->assertOk();

        return OrdemServico::findOrFail($response->json('mensagem.id'));
    }

    private function service(float $price = 200.0): Servico
    {
        return factory(Servico::class)->create(['active' => 'yes', 'vrServico' => $price]);
    }

    private function addItem(OrdemServico $workOrder, array $data)
    {
        return $this->putJson('/api/ordem/servico/adicionar/item/' . $workOrder->id, $data);
    }

    public function testStoreOpensAnEmptyWorkOrder(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->assertSame('aberto', $workOrder->status);
        $this->assertSame($this->cliente->id, (int) $workOrder->pessoa_id);
        $this->assertSame($this->rca->pessoa_id, (int) $workOrder->pessoa_rca_id);
        $this->assertEquals(0, $workOrder->vr_final);
    }

    public function testStoreRequiresTheIdentification(): void
    {
        $this->postJson('/api/ordem/servico/store', ['pessoa_id' => $this->cliente->id])
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testStoreRejectsAnUnknownProfessional(): void
    {
        $before = OrdemServico::count();

        $this->postJson('/api/ordem/servico/store', ['profissional_id' => 999999] + $this->identification())
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND)
            ->assertJsonPath('mensagem', fn ($message) => str_contains($message, __('work_order.professional_not_found')));

        $this->assertSame($before, OrdemServico::count());
    }

    public function testAddItemAppliesTheDiscountAndRecalculatesTheTotals(): void
    {
        $workOrder = $this->createWorkOrder();
        $service = $this->service();

        $this->addItem($workOrder, ['servico_id' => $service->id, 'qtd' => 2, 'vrItemBruto' => '200,00', 'vrItem' => '150,00'])
            ->assertOk();

        $item = ServicoItem::where('ordem_servico_id', $workOrder->id)->firstOrFail();
        $this->assertEquals(400, $item->vrTotal);
        $this->assertEquals(300, $item->vr_final);
        $this->assertEquals(50, $item->vr_desconto);
        $this->assertEquals(25, $item->pct_desconto);

        $workOrder->refresh();
        $this->assertEquals(400, $workOrder->vrTotal);
        $this->assertEquals(300, $workOrder->vr_final);
        $this->assertEquals(100, $workOrder->vr_desconto);
    }

    public function testAddItemWithAnExistingItemUpdatesIt(): void
    {
        $workOrder = $this->createWorkOrder();
        $service = $this->service();
        $this->addItem($workOrder, ['servico_id' => $service->id, 'qtd' => 1, 'vrItem' => 100])->assertOk();
        $item = ServicoItem::where('ordem_servico_id', $workOrder->id)->firstOrFail();

        $this->addItem($workOrder, ['os_item_id' => $item->id, 'servico_id' => $service->id, 'qtd' => 3, 'vrItem' => 100])->assertOk();

        $this->assertSame(1, ServicoItem::where('ordem_servico_id', $workOrder->id)->where('active', 'yes')->count());
        $this->assertEquals(300, $workOrder->refresh()->vr_final);
    }

    public function testAddItemRejectsAServiceWithoutPrice(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->addItem($workOrder, ['servico_id' => $this->service(0)->id, 'qtd' => 1, 'vrItem' => 10])
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testAddItemRequiresTheService(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->addItem($workOrder, ['qtd' => 1, 'vrItem' => 10])->assertStatus(JsonResponse::HTTP_NOT_FOUND);
        $this->addItem($workOrder, ['servico_id' => 999999, 'qtd' => 1, 'vrItem' => 10])->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testRemoveItemDeactivatesItAndRecalculatesTheTotals(): void
    {
        $workOrder = $this->createWorkOrder();
        $service = $this->service();
        $this->addItem($workOrder, ['servico_id' => $service->id, 'qtd' => 1, 'vrItem' => 100])->assertOk();
        $this->addItem($workOrder, ['servico_id' => $service->id, 'qtd' => 1, 'vrItem' => 50])->assertOk();
        $item = ServicoItem::where('ordem_servico_id', $workOrder->id)->orderBy('id')->firstOrFail();

        $this->putJson('/api/ordem/servico/remover/item/' . $item->id)->assertOk();

        $this->assertSame('no', ServicoItem::withTrashed()->find($item->id)->active);
        $this->assertEquals(50, $workOrder->refresh()->vr_final);
    }

    public function testRemoveItemOfAnUnknownItemFails(): void
    {
        $this->putJson('/api/ordem/servico/remover/item/999999')->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testUpdateChangesTheNotes(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->putJson('/api/ordem/servico/update/' . $workOrder->id, ['observacao' => 'Cliente com pele sensível'])
            ->assertOk();

        $this->assertSame('Cliente com pele sensível', $workOrder->refresh()->observacao);
    }

    public function testCancelRequiresAReason(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->putJson('/api/ordem/servico/cancelar/' . $workOrder->id, ['motivo_cancel_id' => 999999])
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);

        $this->assertSame('aberto', $workOrder->refresh()->status);
    }

    public function testCancelledWorkOrderIsLockedForChanges(): void
    {
        $workOrder = $this->createWorkOrder();
        $reason = factory(MotivoCancelamentoOrdemServico::class)->create(['active' => 'yes']);

        $this->putJson('/api/ordem/servico/cancelar/' . $workOrder->id, ['motivo_cancel_id' => $reason->id])->assertOk();

        $workOrder->refresh();
        $this->assertSame('cancelado', $workOrder->status);
        $this->assertSame($reason->id, (int) $workOrder->mt_calcel_id);
        $this->assertSame($this->user->pessoa_id, (int) $workOrder->pess_cancel_id);

        $this->addItem($workOrder, ['servico_id' => $this->service()->id, 'qtd' => 1, 'vrItem' => 10])
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testFinalizeAsQuoteKeepsTheWorkOrderUnbilled(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->putJson('/api/ordem/servico/finalizar/' . $workOrder->id, ['is_orcamento' => 'yes'] + $this->identification())
            ->assertOk();

        $workOrder->refresh();
        $this->assertSame('orcamento', $workOrder->type);
        $this->assertSame('yes', $workOrder->is_orcamento);
        $this->assertSame('no', $workOrder->is_faturado);
    }

    public function testFinalizeWithoutChargesForAnEmptyOrderMarksItAsBilled(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->putJson('/api/ordem/servico/finalizar/' . $workOrder->id, $this->identification())->assertOk();

        $workOrder->refresh();
        $this->assertSame('yes', $workOrder->is_faturado);
        $this->assertSame('pedido', $workOrder->type);

        $this->putJson('/api/ordem/servico/finalizar/' . $workOrder->id, $this->identification())
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }

    public function testFinalizeRejectsAnOrderWithoutEnoughCharges(): void
    {
        $workOrder = $this->createWorkOrder();
        $this->addItem($workOrder, ['servico_id' => $this->service()->id, 'qtd' => 1, 'vrItem' => 100])->assertOk();

        $this->putJson('/api/ordem/servico/finalizar/' . $workOrder->id, $this->identification())
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);

        $this->assertNotSame('yes', $workOrder->refresh()->is_faturado);
    }

    public function testDestroyDeactivatesTheWorkOrder(): void
    {
        $workOrder = $this->createWorkOrder();

        $this->getJson('/api/ordem/servico/destroy/' . $workOrder->id)->assertOk();

        $this->assertSame('no', OrdemServico::withTrashed()->find($workOrder->id)->active);
    }

    public function testDestroyOfAnUnknownWorkOrderFails(): void
    {
        $this->getJson('/api/ordem/servico/destroy/999999')->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }
}
