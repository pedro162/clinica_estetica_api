<?php

namespace Tests\Unit\Domain\Contact;

use App\Domain\Contact\Entities\Contact;
use App\Telefone;
use Tests\Unit\Domain\EntityMappingTestCase;

/** Mapeamento colunas <-> entidade Contact <-> model Telefone. */
class EntityTest extends EntityMappingTestCase
{
    protected function entity(): string
    {
        return Contact::class;
    }

    protected function model(): string
    {
        return Telefone::class;
    }

    protected function columns(): array
    {
        return [
            'id' => '9',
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
