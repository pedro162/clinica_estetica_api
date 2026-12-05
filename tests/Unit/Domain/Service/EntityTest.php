<?php

namespace Tests\Unit\Domain\Service;

use App\Domain\Service\Entities\Service;
use App\Servico;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Service <-> model Servico. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Service::class;
    }

    protected function model(): string
    {
        return Servico::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '5',
            'name' => 'Limpeza de pele',
            'descricao' => 'Sessão completa',
            'vrServico' => '150.5',
            'type' => 'outros',
            'unidade' => 'UN',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'descricao' => 'description',
            'vrServico' => 'value',
            'unidade' => 'unit',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
