<?php

namespace Tests\Unit\Domain\City;

use App\Cidade;
use App\Domain\City\Entities\City;
use Tests\TestCase;

class EntityTest extends TestCase
{
    private function attributes(City $entity): array
    {
        $model = $entity->build();
        $this->assertInstanceOf(Cidade::class, $model);

        $attributes = array_map('strval', $model->getAttributes());
        ksort($attributes);

        return $attributes;
    }

    public function testBuildsTheModelFromDatabaseColumns(): void
    {
        $columns = [
            'id' => '9',
            'nmCidade' => 'Belo Horizonte',
            'sigla' => 'BH',
            'estado_id' => '13',
            'cdCidade' => '3106200',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
        ksort($columns);

        $this->assertSame($columns, $this->attributes(City::buildEntity($columns)));
    }

    public function testAcceptsTheAlternativeKeys(): void
    {
        $attributes = $this->attributes(City::buildEntity([
            'city_id' => 9,
            'name' => 'Contagem',
            'slug' => 'CTG',
            'stateId' => 13,
            'code' => '3118601',
            'tenantId' => 1,
            'userId' => 2,
            'userUpdateId' => 3,
        ]));

        $this->assertSame('9', $attributes['id']);
        $this->assertSame('Contagem', $attributes['nmCidade']);
        $this->assertSame('CTG', $attributes['sigla']);
        $this->assertSame('13', $attributes['estado_id']);
        $this->assertSame('3118601', $attributes['cdCidade']);
        $this->assertSame('1', $attributes['tenant_id']);
    }

    public function testNameIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        City::buildEntity([]);
    }
}
