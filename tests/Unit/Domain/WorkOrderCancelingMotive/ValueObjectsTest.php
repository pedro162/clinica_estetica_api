<?php

namespace Tests\Unit\Domain\WorkOrderCancelingMotive;

use App\Domain\WorkOrderCancelingMotive\ValueObjects\WorkOrderCancelingMotiveDescription;
use App\Domain\WorkOrderCancelingMotive\ValueObjects\WorkOrderCancelingMotiveId;
use App\Domain\WorkOrderCancelingMotive\ValueObjects\WorkOrderCancelingMotivePersonId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio WorkOrderCancelingMotive.
 * Cada caso declara a entrada e o valor esperado em __toString().
 */
class ValueObjectsTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testAcceptsValidValues(string $class, mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) new $class($value));
    }

    public static function validValues(): array
    {
        return [
            'WorkOrderCancelingMotiveDescription #1' => [WorkOrderCancelingMotiveDescription::class, 'valor livre', 'valor livre'],
            'WorkOrderCancelingMotiveDescription #2' => [WorkOrderCancelingMotiveDescription::class, '', ''],
            'WorkOrderCancelingMotiveId #1' => [WorkOrderCancelingMotiveId::class, 'valor livre', 'valor livre'],
            'WorkOrderCancelingMotiveId #2' => [WorkOrderCancelingMotiveId::class, '', ''],
            'WorkOrderCancelingMotivePersonId #1' => [WorkOrderCancelingMotivePersonId::class, 'valor livre', 'valor livre'],
            'WorkOrderCancelingMotivePersonId #2' => [WorkOrderCancelingMotivePersonId::class, '', ''],
        ];
    }
}
