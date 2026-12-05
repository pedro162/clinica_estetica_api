<?php

namespace Tests\Feature\Category;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetAllCategoryControllerTest extends TestCase
{
    //use RefreshDatabase;

    public function testGetAllCategoriesReturnsOk(): void
    {
        $user = factory(User::class)->create();

        $response = $this
            ->actingAs($user, 'api')
            ->getJson(route('categories.index'));

        $response->assertStatus(200);
    }
}
