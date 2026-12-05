<?php

namespace Tests\Unit\Domain\Category;

use App\Domain\Category\Entities\Category;
use App\Categoria;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Category <-> model Categoria. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Category::class;
    }

    protected function model(): string
    {
        return Categoria::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '10',
            'name' => 'Cosméticos',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
