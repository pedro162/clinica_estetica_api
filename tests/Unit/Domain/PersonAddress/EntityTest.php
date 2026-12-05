<?php

namespace Tests\Unit\Domain\PersonAddress;

use App\Domain\PersonAddress\Entities\PersonAddress;
use App\Logradouro;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade PersonAddress <-> model Logradouro. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return PersonAddress::class;
    }

    protected function model(): string
    {
        return Logradouro::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '3',
            'logradouro' => 'Rua A',
            'cidade' => 'São Paulo',
            'cep' => '01001000',
            'bairro' => 'Centro',
            'estado' => 'SP',
            'complemento' => 'Sala 2',
            'numero' => '100',
            'bloco' => 'B',
            'importancia' => 'principal',
            'tipo' => 'residencial',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    protected function aliases(): array
    {
        return [
            'logradouro' => 'street',
            'cidade' => 'city',
            'cep' => 'postalCode',
            'bairro' => 'neighborhood',
            'estado' => 'state',
            'complemento' => 'complement',
            'numero' => 'number',
            'bloco' => 'block',
            'importancia' => 'importance',
            'tipo' => 'type',
            'tenant_id' => 'tenantId',
            'user_id' => 'userId',
            'user_update_id' => 'userUpdateId',
        ];
    }
}
