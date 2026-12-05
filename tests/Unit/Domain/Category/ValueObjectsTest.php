<?php

namespace Tests\Unit\Domain\Category;

use App\Domain\Category\ValueObjects\CategoryId;
use App\Domain\Category\ValueObjects\CategoryName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Category.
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
            'CategoryId #1' => [CategoryId::class, 'valor livre', 'valor livre'],
            'CategoryId #2' => [CategoryId::class, '', ''],
            'CategoryName #1' => [CategoryName::class, 'valor livre', 'valor livre'],
            'CategoryName #2' => [CategoryName::class, '', ''],
        ];
    }
}
