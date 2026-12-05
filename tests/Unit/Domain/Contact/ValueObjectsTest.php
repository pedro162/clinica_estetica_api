<?php

namespace Tests\Unit\Domain\Contact;

use App\Domain\Contact\ValueObjects\ContactId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Contact.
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
            'ContactId #1' => [ContactId::class, '0', '0'],
            'ContactId #2' => [ContactId::class, '15', '15'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'ContactId #1' => [ContactId::class, '-1'],
        ];
    }
}
