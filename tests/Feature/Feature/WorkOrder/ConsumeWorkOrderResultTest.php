<?php

namespace Tests\Feature\Feature\WorkOrder;

use Tests\TestCase;

class ConsumeWorkOrderResultTest extends TestCase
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
