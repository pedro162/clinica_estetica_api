<?php

namespace Tests\Unit\Domain\BaseEntity;

use App\Domain\BaseEntity\ValueObjects\BaseEntityTenantId;
use App\Domain\BaseEntity\ValueObjects\BaseEntityUserId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio BaseEntity.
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
            'BaseEntityTenantId #1' => [BaseEntityTenantId::class, 'Valor de teste', 'Valor de teste'],
            'BaseEntityUserId #1' => [BaseEntityUserId::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'BaseEntityTenantId #1' => [BaseEntityTenantId::class, ''],
            'BaseEntityTenantId #2' => [BaseEntityTenantId::class, '   '],
            'BaseEntityUserId #1' => [BaseEntityUserId::class, ''],
            'BaseEntityUserId #2' => [BaseEntityUserId::class, '   '],
        ];
    }
}
