<?php

namespace Tests\Unit\Domain\CreditCardBrand;

use App\Domain\CreditCardBrand\ValueObjects\CreditCardBrandId;
use App\Domain\CreditCardBrand\ValueObjects\CreditCardBrandIsStandard;
use App\Domain\CreditCardBrand\ValueObjects\CreditCardBrandName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio CreditCardBrand.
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
            'CreditCardBrandId #1' => [CreditCardBrandId::class, 'Valor de teste', 'Valor de teste'],
            'CreditCardBrandIsStandard #1' => [CreditCardBrandIsStandard::class, 'yes', 'yes'],
            'CreditCardBrandIsStandard #2' => [CreditCardBrandIsStandard::class, 'no', 'no'],
            'CreditCardBrandName #1' => [CreditCardBrandName::class, 'valor', 'valor'],
            'CreditCardBrandName #2' => [CreditCardBrandName::class, 'yes', 'yes'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'CreditCardBrandId #1' => [CreditCardBrandId::class, ''],
            'CreditCardBrandId #2' => [CreditCardBrandId::class, '   '],
            'CreditCardBrandIsStandard #1' => [CreditCardBrandIsStandard::class, ''],
            'CreditCardBrandIsStandard #2' => [CreditCardBrandIsStandard::class, 'sim'],
            'CreditCardBrandIsStandard #3' => [CreditCardBrandIsStandard::class, 'YES'],
            'CreditCardBrandName #1' => [CreditCardBrandName::class, ''],
        ];
    }
}
