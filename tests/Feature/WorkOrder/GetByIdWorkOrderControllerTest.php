<?php

namespace Tests\Feature\WorkOrder;

use App\OrdemServico;
use App\User;
use Tests\TestCase;

class GetByIdWorkOrderControllerTest extends TestCase
{
    //use RefreshDatabase;

    public function testGetWorkOrderByIdReturnsOk(): void
    {
        $user = factory(User::class)->create();
        $workOrder = factory(OrdemServico::class)->create();

        $response = $this
            ->actingAs($user, 'api')
            ->getJson(
                route('work-orders.show', ['id' => $workOrder->id])
            );

        $response->assertStatus(200);
    }
}
