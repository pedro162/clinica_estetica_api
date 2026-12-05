<?php

namespace Tests\Feature\WorkOrder\Actions;

use App\MotivoCancelamentoOrdemServico;
use App\OrdemServico;
use App\Pessoa;
use App\Servico;
use App\User;
use Illuminate\Http\JsonResponse;
use Tests\TestCase;

/**
 * Uma OS faturada ou encerrada não pode ser faturada de novo, cancelada nem alterada,
 * e esses erros de negócio retornam 400 (não 500).
 */
class WorkOrderStateRulesTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = factory(User::class)->create();
        $this->user->pessoa_id = factory(Pessoa::class)->create()->id;
        $this->user->save();
        $this->user->refresh();
    }

    public function testInvoicedWorkOrderCannotBeConcludedAgain()
    {
        $workOrder = $this->workOrder(['is_faturado' => 'yes', 'status' => 'aberto']);

        $this->actingAs($this->user, 'api')
            ->postJson(route('work-orders.conclude', ['id' => $workOrder->id]), $this->identification($workOrder))
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testInvoicedWorkOrderCannotBeFinalizedAgain()
    {
        $workOrder = $this->workOrder(['is_faturado' => 'yes', 'status' => 'aberto']);

        $this->actingAs($this->user, 'api')
            ->postJson(route('work-orders.finalize', ['id' => $workOrder->id]), $this->identification($workOrder))
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testInvoicedWorkOrderCannotBeCanceled()
    {
        $workOrder = $this->workOrder(['is_faturado' => 'yes', 'status' => 'aberto']);
        $reason = factory(MotivoCancelamentoOrdemServico::class)->create(['active' => 'yes']);

        $this->actingAs($this->user, 'api')
            ->putJson(route('work-orders.cancel', ['id' => $workOrder->id]), ['motivo_cancel_id' => $reason->id])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);

        $this->assertNotEquals('cancelado', $workOrder->refresh()->status);
    }

    public function testCanceledWorkOrderDoesNotAcceptNewItems()
    {
        $workOrder = $this->workOrder(['is_faturado' => 'no', 'status' => 'cancelado']);
        $service = factory(Servico::class)->create();

        $this->actingAs($this->user, 'api')
            ->postJson(route('work-orders.add-item', ['id' => $workOrder->id]), [
                'servico_id' => $service->id,
                'qtd' => 1,
                'vrItem' => 100,
            ])
            ->assertStatus(JsonResponse::HTTP_BAD_REQUEST);
    }

    public function testItemQuantityMustBePositive()
    {
        $workOrder = $this->workOrder(['is_faturado' => 'no', 'status' => 'aberto']);
        $service = factory(Servico::class)->create();

        $this->actingAs($this->user, 'api')
            ->postJson(route('work-orders.add-item', ['id' => $workOrder->id]), [
                'servico_id' => $service->id,
                'qtd' => 0,
                'vrItem' => 100,
            ])
            ->assertStatus(JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['qtd']);
    }

    public function testItemDiscountIsReflectedInWorkOrderTotals()
    {
        $workOrder = $this->workOrder(['is_faturado' => 'no', 'status' => 'aberto']);
        $service = factory(Servico::class)->create(['vrServico' => 100]);

        $this->actingAs($this->user, 'api')
            ->postJson(route('work-orders.add-item', ['id' => $workOrder->id]), [
                'servico_id' => $service->id,
                'qtd' => 2,
                'vrItemBruto' => 100,
                'vrItem' => 90,
            ])
            ->assertStatus(JsonResponse::HTTP_OK);

        $workOrder->refresh();

        $this->assertEqualsWithDelta(200, (float) $workOrder->vrTotal, 0.001);
        $this->assertEqualsWithDelta(180, (float) $workOrder->vr_final, 0.001);
        $this->assertEqualsWithDelta(20, (float) $workOrder->vr_desconto, 0.001);
    }

    private function workOrder(array $attributes): OrdemServico
    {
        return factory(OrdemServico::class)->create(array_merge([
            'tenant_id' => $this->user->tenant_id,
            'user_id' => $this->user->id,
        ], $attributes));
    }

    private function identification(OrdemServico $workOrder): array
    {
        return [
            'filial_id' => $workOrder->filial_id,
            'pessoa_id' => $workOrder->pessoa_id,
            'rca_id' => $workOrder->pessoa_rca_id,
        ];
    }
}
