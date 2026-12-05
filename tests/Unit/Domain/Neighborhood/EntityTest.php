<?php

namespace Tests\Unit\Domain\Neighborhood;

use App\Domain\Neighborhood\Entities\Neighborhood;
use App\Bairro;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Neighborhood <-> model Bairro. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Neighborhood::class;
    }

    protected function model(): string
    {
        return Bairro::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '4',
            'name' => 'Centro',
            'codIbge' => '3550308',
            'cep' => '01001000',
            'cidade_id' => '7',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'cidade_id' => 'cityId',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
