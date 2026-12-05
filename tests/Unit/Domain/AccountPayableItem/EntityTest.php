<?php

namespace Tests\Unit\Domain\AccountPayableItem;

use App\ContaPagarItem;
use App\Domain\AccountPayableItem\Entities\AccountPayableItem;
use Tests\TestCase;

class EntityTest extends TestCase
{
    private function columns(): array
    {
        return [
            'id' => '11',
            'status' => 'aberto',
            'vrBruto' => '150.00',
            'vrLiquido' => '140.00',
            'vrDevolvido' => '0.00',
            'vrPago' => '0.00',
            'vrTaxa' => '5.00',
            'vrDesconto' => '10.00',
            'vrJuros' => '5.00',
            'conta_pagar_id' => '3',
            'documento' => 'NF-1',
            'dtPagamento' => '2026-12-10',
            'descricao' => 'Parcela 1/2',
            'forma_pagamentos_id' => '4',
            'tenant_id' => '1',
            'user_id' => '2',
            'user_update_id' => '3',
            'active' => 'yes',
        ];
    }

    public function testBuildsTheModelFromDatabaseColumns(): void
    {
        $model = AccountPayableItem::buildEntity($this->columns())->build();

        $this->assertInstanceOf(ContaPagarItem::class, $model);
        $expected = $this->columns();
        $actual = array_map('strval', $model->getAttributes());
        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual);
    }

    public function testAcceptsThePropertyNames(): void
    {
        $entity = AccountPayableItem::buildEntity([
            'grossValue' => '99.999',
            'payableAccountId' => 3,
            'paymentDate' => '2026-12-10',
            'tenantId' => 1,
            'userId' => 2,
            'userUpdateId' => 5,
        ]);

        $this->assertSame('100.00', (string) $entity->getAmount('grossValue'));
        $this->assertNull($entity->getAmount('netValue'));
        $this->assertSame(
            ['tenant_id' => '1', 'user_id' => '2', 'user_update_id' => '5', 'vrBruto' => '100.00', 'conta_pagar_id' => '3', 'dtPagamento' => '2026-12-10'],
            $entity->toArray()
        );
    }

    public function testIgnoresZeroIdAndEmptyValues(): void
    {
        $this->assertSame([], AccountPayableItem::buildEntity(['id' => 0, 'status' => '', 'vrBruto' => ''])->toArray());
    }

    public function testRejectsAnInvalidStatus(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AccountPayableItem::buildEntity(['status' => 'desconhecido']);
    }
}
