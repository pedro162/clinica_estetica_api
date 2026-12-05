<?php

namespace Tests\Unit\Domain\Country;

use App\Domain\Country\ValueObjects\CountryCode;
use App\Domain\Country\ValueObjects\CountryId;
use App\Domain\Country\ValueObjects\CountryIsDefault;
use App\Domain\Country\ValueObjects\CountryName;
use App\Domain\Country\ValueObjects\CountryTenantId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Country.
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
            'CountryCode #1' => [CountryCode::class, 'Valor de teste', 'Valor de teste'],
            'CountryId #1' => [CountryId::class, 'Valor de teste', 'Valor de teste'],
            'CountryIsDefault #1' => [CountryIsDefault::class, true, '1'],
            'CountryIsDefault #2' => [CountryIsDefault::class, false, ''],
            'CountryName #1' => [CountryName::class, 'Valor de teste', 'Valor de teste'],
            'CountryTenantId #1' => [CountryTenantId::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'CountryCode #1' => [CountryCode::class, ''],
            'CountryCode #2' => [CountryCode::class, '   '],
            'CountryId #1' => [CountryId::class, ''],
            'CountryId #2' => [CountryId::class, '   '],
            'CountryName #1' => [CountryName::class, ''],
            'CountryName #2' => [CountryName::class, '   '],
            'CountryTenantId #1' => [CountryTenantId::class, ''],
            'CountryTenantId #2' => [CountryTenantId::class, '   '],
        ];
    }
}
