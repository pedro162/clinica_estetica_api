<?php

namespace Tests\Unit\Domain\Person;

use App\Domain\Person\Entities\Person;
use App\Pessoa;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Person <-> model Pessoa. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Person::class;
    }

    protected function model(): string
    {
        return Pessoa::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '8',
            'name' => 'Maria',
            'name_opcional' => 'Mari',
            'documento' => '12345678901',
            'documento_complementar' => '123456',
            'email' => 'maria@example.com',
            'nascimento_fundacao' => '1990-05-10',
            'sexo' => 'F',
            'tipo' => 'fisica',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'name_opcional' => 'optionalName',
            'documento' => 'document',
            'documento_complementar' => 'extraDocument',
            'nascimento_fundacao' => 'birthOrFoundation',
            'sexo' => 'sex',
            'tipo' => 'type',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
