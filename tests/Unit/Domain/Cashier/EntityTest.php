<?php

namespace Tests\Unit\Domain\Cashier;

use App\Caixa;
use App\Domain\Cashier\Entities\Cashier;
use App\Domain\Cashier\ValueObjects\CashierOpenStatus;
use Tests\TestCase;

class EntityTest extends TestCase
{
    private function columns(): array
    {
        return [
            'id' => '5',
            'name' => 'Caixa principal',
            'type' => 'convencional',
            'vrMin' => '10.5',
            'vrMax' => '1000',
            'tpSaldo' => 'positivo',
            'vrSaldo' => '250.75',
            'status_bloqueio' => 'liberado',
            'status_abertura' => 'open',
            'aceita_transferencia' => 'yes',
            'filial_id' => '2',
            'tenant_id' => '1',
            'user_id' => '3',
            'user_update_id' => '4',
            'active' => 'yes',
        ];
    }

    private function attributes(Cashier $entity): array
    {
        $model = $entity->build();
        $this->assertInstanceOf(Caixa::class, $model);

        $attributes = array_map('strval', $model->getAttributes());
        ksort($attributes);

        return $attributes;
    }

    public function testBuildsTheModelFromDatabaseColumns(): void
    {
        $expected = $this->columns();
        ksort($expected);

        $this->assertSame($expected, $this->attributes(Cashier::buildEntity($this->columns())));
    }

    public function testAcceptsTheCamelCaseKeys(): void
    {
        $entity = Cashier::buildEntity([
            'id' => 5,
            'name' => 'Caixa principal',
            'type' => 'banco',
            'minValue' => 1,
            'maxValue' => 2,
            'balanceType' => 'negativo',
            'balance' => 3,
            'blockStatus' => 'bloqueado',
            'openStatus' => 'close',
            'acceptTransfer' => 'no',
            'branchId' => 7,
            'tenantId' => 1,
            'userId' => 3,
            'userUpdateId' => 4,
        ]);

        $this->assertSame('banco', (string) $entity->getType());
        $this->assertSame('1', (string) $entity->getMinValue());
        $this->assertSame('2', (string) $entity->getMaxValue());
        $this->assertSame('negativo', (string) $entity->getBalanceType());
        $this->assertSame('3', (string) $entity->getBalance());
        $this->assertSame('bloqueado', (string) $entity->getBlockStatus());
        $this->assertSame('no', (string) $entity->getAcceptTransfer());
        $this->assertSame('7', (string) $entity->getBranchId());
    }

    public function testOpenStatusGetterReturnsTheOpenStatus(): void
    {
        $status = Cashier::buildEntity(['name' => 'Caixa', 'openStatus' => 'open'])->getOpenStatus();

        $this->assertInstanceOf(CashierOpenStatus::class, $status);
        $this->assertSame('open', (string) $status);
    }

    public function testMissingOptionalFieldsFallBackToDefaults(): void
    {
        $attributes = $this->attributes(Cashier::buildEntity(['name' => 'Caixa']));

        $this->assertSame('0', $attributes['id']);
        $this->assertSame('0', $attributes['vrSaldo']);
        $this->assertArrayNotHasKey('type', $attributes);
        $this->assertSame('0', $attributes['tenant_id']);
    }

    public function testNameIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Cashier::buildEntity([]);
    }

    public function testRejectsInvalidValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Cashier::buildEntity(['name' => 'Caixa', 'vrMin' => -1]);
    }
}
