<?php

namespace Tests\Unit\Domain\WorkOrderCancelingMotive;

use App\Domain\WorkOrderCancelingMotive\Entities\WorkOrderCancelingMotive;
use App\MotivoCancelamentoOrdemServico;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade WorkOrderCancelingMotive <-> model MotivoCancelamentoOrdemServico. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return WorkOrderCancelingMotive::class;
    }

    protected function model(): string
    {
        return MotivoCancelamentoOrdemServico::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '2',
            'motivo' => 'Cliente desistiu',
            'pessoa_id' => '8',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'motivo' => 'motive',
            'pessoa_id' => 'person_id',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
