<?php

namespace Tests\Unit\Domain\Seller;

use App\Domain\Seller\Entities\Seller;
use App\Rca;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Seller <-> model Rca. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Seller::class;
    }

    protected function model(): string
    {
        return Rca::class;
    }

    protected function columns(): array
    {
        return [
            'filial_id' => '1',
            'pessoa_id' => '8',
            'acessaTodosRcas' => 'no',
            'situacao' => 'ativo',
            'metaPositivacao' => '10',
            'metaMargem' => '12.5',
            'metaFaturamento' => '5000',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'filial_id' => 'branchId',
            'pessoa_id' => 'personId',
            'acessaTodosRcas' => 'accessAll',
            'situacao' => 'status',
            'metaPositivacao' => 'positivityGoal',
            'metaMargem' => 'marginGoal',
            'metaFaturamento' => 'revenueGoal',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
