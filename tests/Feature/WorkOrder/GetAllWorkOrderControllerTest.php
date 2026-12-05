<?php

namespace Tests\Feature\WorkOrder;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetAllWorkOrderControllerTest extends TestCase
{
    //use RefreshDatabase;

    public function testGetAllWorkOrdersReturnsOk(): void
    {
        $user = factory(User::class)->create();

        $response = $this
            ->actingAs($user, 'api')
            ->getJson(route('work-orders.index'));

        $response->assertStatus(200);
    }
}
