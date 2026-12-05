<?php

namespace Tests\Unit\Domain\Country;

use App\Domain\Country\Entities\Country;
use App\Pais;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Country <-> model Pais. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Country::class;
    }

    protected function model(): string
    {
        return Pais::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '1',
            'nmPais' => 'Brasil',
            'cdPais' => 'BR',
            'padrao' => 'yes',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'nmPais' => 'name',
            'cdPais' => 'code',
            'padrao' => 'isDefault',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
