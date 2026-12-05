<?php

namespace Tests\Unit\Domain\AccountPayableItem;

use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemId;
use App\Domain\AccountPayableItem\ValueObjects\AccountPayableItemStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio AccountPayableItem.
 * Cada caso declara a entrada e o valor esperado em __toString().
 */
class ValueObjectsTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testAcceptsValidValues(string $class, mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string) new $class($value));
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $class, mixed $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new $class($value);
    }

    public static function validValues(): array
    {
        return [
            'AccountPayableItemId #1' => [AccountPayableItemId::class, '12', '12'],
            'AccountPayableItemStatus #1' => [AccountPayableItemStatus::class, 'aberto', 'aberto'],
            'AccountPayableItemStatus #2' => [AccountPayableItemStatus::class, 'pago', 'pago'],
            'AccountPayableItemStatus #3' => [AccountPayableItemStatus::class, 'estornado', 'estornado'],
            'AccountPayableItemStatus #4' => [AccountPayableItemStatus::class, 'devolvido', 'devolvido'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'AccountPayableItemId #1' => [AccountPayableItemId::class, '12a'],
            'AccountPayableItemId #2' => [AccountPayableItemId::class, '-1'],
            'AccountPayableItemId #3' => [AccountPayableItemId::class, ''],
            'AccountPayableItemStatus #1' => [AccountPayableItemStatus::class, 'cancelado'],
            'AccountPayableItemStatus #2' => [AccountPayableItemStatus::class, ''],
        ];
    }
}
