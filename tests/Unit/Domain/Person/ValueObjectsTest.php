<?php

namespace Tests\Unit\Domain\Person;

use App\Domain\Person\ValueObjects\PersonBirthOrFoundation;
use App\Domain\Person\ValueObjects\PersonDocument;
use App\Domain\Person\ValueObjects\PersonEmail;
use App\Domain\Person\ValueObjects\PersonExtraDocument;
use App\Domain\Person\ValueObjects\PersonId;
use App\Domain\Person\ValueObjects\PersonName;
use App\Domain\Person\ValueObjects\PersonOptionalName;
use App\Domain\Person\ValueObjects\PersonSex;
use App\Domain\Person\ValueObjects\PersonType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Person.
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
            'PersonBirthOrFoundation #1' => [PersonBirthOrFoundation::class, '1990-05-20', '1990-05-20'],
            'PersonBirthOrFoundation #2' => [PersonBirthOrFoundation::class, '1990-05-20 10:00:00', '1990-05-20'],
            'PersonDocument #1' => [PersonDocument::class, '12345678901', '12345678901'],
            'PersonDocument #2' => [PersonDocument::class, '12345678000199', '12345678000199'],
            'PersonEmail #1' => [PersonEmail::class, 'cliente@exemplo.com', 'cliente@exemplo.com'],
            'PersonEmail #2' => [PersonEmail::class, '', ''],
            'PersonExtraDocument #1' => [PersonExtraDocument::class, '123456', '123456'],
            'PersonExtraDocument #2' => [PersonExtraDocument::class, '', ''],
            'PersonId #1' => [PersonId::class, 'Valor de teste', 'Valor de teste'],
            'PersonName #1' => [PersonName::class, 'Valor de teste', 'Valor de teste'],
            'PersonOptionalName #1' => [PersonOptionalName::class, 'valor livre', 'valor livre'],
            'PersonOptionalName #2' => [PersonOptionalName::class, '', ''],
            'PersonSex #1' => [PersonSex::class, 'Valor de teste', 'Valor de teste'],
            'PersonType #1' => [PersonType::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'PersonBirthOrFoundation #1' => [PersonBirthOrFoundation::class, ''],
            'PersonBirthOrFoundation #2' => [PersonBirthOrFoundation::class, '   '],
            'PersonDocument #1' => [PersonDocument::class, ''],
            'PersonDocument #2' => [PersonDocument::class, '  '],
            'PersonDocument #3' => [PersonDocument::class, '123.456.789-01'],
            'PersonDocument #4' => [PersonDocument::class, '12a'],
            'PersonEmail #1' => [PersonEmail::class, 'email-invalido'],
            'PersonEmail #2' => [PersonEmail::class, 'a@'],
            'PersonExtraDocument #1' => [PersonExtraDocument::class, '12.345-6'],
            'PersonExtraDocument #2' => [PersonExtraDocument::class, '12a'],
            'PersonId #1' => [PersonId::class, ''],
            'PersonId #2' => [PersonId::class, '   '],
            'PersonName #1' => [PersonName::class, ''],
            'PersonName #2' => [PersonName::class, '   '],
            'PersonSex #1' => [PersonSex::class, ''],
            'PersonSex #2' => [PersonSex::class, '   '],
            'PersonType #1' => [PersonType::class, ''],
            'PersonType #2' => [PersonType::class, '   '],
        ];
    }
}
