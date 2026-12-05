<?php

namespace Tests\Unit\Domain\Parameter;

use App\Domain\Parameter\ValueObjects\ParameterId;
use App\Domain\Parameter\ValueObjects\ParameterName;
use App\Domain\Parameter\ValueObjects\ParameterTenantId;
use App\Domain\Parameter\ValueObjects\ParameterType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Parameter.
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
            'ParameterId #1' => [ParameterId::class, 'Valor de teste', 'Valor de teste'],
            'ParameterName #1' => [ParameterName::class, 'Valor de teste', 'Valor de teste'],
            'ParameterTenantId #1' => [ParameterTenantId::class, 'Valor de teste', 'Valor de teste'],
            'ParameterType #1' => [ParameterType::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'ParameterId #1' => [ParameterId::class, ''],
            'ParameterId #2' => [ParameterId::class, '   '],
            'ParameterName #1' => [ParameterName::class, ''],
            'ParameterName #2' => [ParameterName::class, '   '],
            'ParameterTenantId #1' => [ParameterTenantId::class, ''],
            'ParameterTenantId #2' => [ParameterTenantId::class, '   '],
            'ParameterType #1' => [ParameterType::class, ''],
            'ParameterType #2' => [ParameterType::class, '   '],
        ];
    }
}
