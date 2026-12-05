<?php

namespace Tests\Unit\Domain\City;

use App\Domain\City\ValueObjects\CityCode;
use App\Domain\City\ValueObjects\CityId;
use App\Domain\City\ValueObjects\CityName;
use App\Domain\City\ValueObjects\CitySlug;
use App\Domain\City\ValueObjects\CityStateId;
use App\Domain\City\ValueObjects\CityTenantId;
use App\Domain\City\ValueObjects\CityUserId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio City.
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
            'CityCode #1' => [CityCode::class, 'Valor de teste', 'Valor de teste'],
            'CityId #1' => [CityId::class, 'Valor de teste', 'Valor de teste'],
            'CityName #1' => [CityName::class, 'Valor de teste', 'Valor de teste'],
            'CitySlug #1' => [CitySlug::class, 'Valor de teste', 'Valor de teste'],
            'CityStateId #1' => [CityStateId::class, 'Valor de teste', 'Valor de teste'],
            'CityTenantId #1' => [CityTenantId::class, 'Valor de teste', 'Valor de teste'],
            'CityUserId #1' => [CityUserId::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'CityCode #1' => [CityCode::class, ''],
            'CityCode #2' => [CityCode::class, '   '],
            'CityId #1' => [CityId::class, ''],
            'CityId #2' => [CityId::class, '   '],
            'CityName #1' => [CityName::class, ''],
            'CityName #2' => [CityName::class, '   '],
            'CitySlug #1' => [CitySlug::class, ''],
            'CitySlug #2' => [CitySlug::class, '   '],
            'CityStateId #1' => [CityStateId::class, ''],
            'CityStateId #2' => [CityStateId::class, '   '],
            'CityTenantId #1' => [CityTenantId::class, ''],
            'CityTenantId #2' => [CityTenantId::class, '   '],
            'CityUserId #1' => [CityUserId::class, ''],
            'CityUserId #2' => [CityUserId::class, '   '],
        ];
    }
}
