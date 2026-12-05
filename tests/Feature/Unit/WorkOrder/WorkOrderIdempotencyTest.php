<?php

namespace Tests\Feature\Unit\WorkOrder;

use Tests\TestCase;

class WorkOrderIdempotencyTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function testExample(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
