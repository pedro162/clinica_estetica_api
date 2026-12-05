<?php

namespace Tests\Unit\Domain\FinancialMovements;

use App\Domain\FinancialMovements\Entities\FinancialMovements;
use App\FinanceiroMovimentacoe;
use Tests\TestCase;

class EntityTest extends TestCase
{
    private function attributes(array $data): array
    {
        $model = FinancialMovements::buildEntity($data)->build();
        $this->assertInstanceOf(FinanceiroMovimentacoe::class, $model);

        $attributes = array_map('strval', $model->getAttributes());
        ksort($attributes);

        return $attributes;
    }

    public function testBuildsTheModelFromDatabaseColumns(): void
    {
        $columns = [
            'id' => '4',
            'filial_id' => '2',
            'tenant_id' => '1',
            'user_id' => '3',
            'user_update_id' => '5',
            'active' => 'yes',
        ];
        ksort($columns);

        $this->assertSame($columns, $this->attributes($columns));
    }

    public function testAcceptsTheCamelCaseKeys(): void
    {
        $attributes = $this->attributes(['id' => 4, 'branchId' => 2, 'tenantId' => 1, 'userId' => 3, 'userUpdateId' => 5]);

        $this->assertSame('2', $attributes['filial_id']);
        $this->assertSame('1', $attributes['tenant_id']);
        $this->assertSame('3', $attributes['user_id']);
        $this->assertSame('5', $attributes['user_update_id']);
    }

    public function testEmptyDataFallsBackToZeroIds(): void
    {
        $attributes = $this->attributes([]);

        $this->assertSame('0', $attributes['id']);
        $this->assertSame('0', $attributes['filial_id']);
        $this->assertSame('', $attributes['active']);
    }
}
