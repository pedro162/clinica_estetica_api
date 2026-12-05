<?php

namespace Tests\Unit\Domain\Parameter;

use App\Domain\Parameter\Entities\Parameter;
use App\Domain\Parameter\ValueObjects\ParameterId;
use App\Domain\Parameter\ValueObjects\ParameterName;
use App\Domain\Parameter\ValueObjects\ParameterTenantId;
use App\Domain\Parameter\ValueObjects\ParameterType;
use App\Parametro;
use Tests\TestCase;

class EntityTest extends TestCase
{
    public function testSettersAndGetters(): void
    {
        $entity = (new Parameter())
            ->id(new ParameterId('3'))
            ->name(new ParameterName('dias_vencimento'))
            ->type(new ParameterType('number'))
            ->tenantId(new ParameterTenantId('1'));

        $this->assertSame('3', (string) $entity->getId());
        $this->assertSame('dias_vencimento', (string) $entity->getName());
        $this->assertSame('number', (string) $entity->getType());
        $this->assertSame('1', (string) $entity->getTenantId());
    }

    public function testBuildsTheModel(): void
    {
        $model = (new Parameter())
            ->name(new ParameterName('dias_vencimento'))
            ->type(new ParameterType('number'))
            ->tenantId(new ParameterTenantId('1'))
            ->build();

        $this->assertInstanceOf(Parametro::class, $model);
        $this->assertSame('dias_vencimento', $model->name);
        $this->assertSame('number', $model->type);
        $this->assertSame('1', $model->tenant_id);
    }

    public function testGettersReturnNullWhenEmpty(): void
    {
        $entity = new Parameter();

        $this->assertNull($entity->getId());
        $this->assertNull($entity->getName());
    }
}
