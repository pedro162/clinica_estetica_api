<?php

namespace Tests\Unit\Domain\Template;

use App\Domain\Template\ValueObjects\TemplateBody;
use App\Domain\Template\ValueObjects\TemplateId;
use App\Domain\Template\ValueObjects\TemplateLanguage;
use App\Domain\Template\ValueObjects\TemplateTitle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Template.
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
            'TemplateBody #1' => [TemplateBody::class, 'valor livre', 'valor livre'],
            'TemplateBody #2' => [TemplateBody::class, '', ''],
            'TemplateId #1' => [TemplateId::class, 'Valor de teste', 'Valor de teste'],
            'TemplateLanguage #1' => [TemplateLanguage::class, 'Valor de teste', 'Valor de teste'],
            'TemplateTitle #1' => [TemplateTitle::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'TemplateId #1' => [TemplateId::class, ''],
            'TemplateId #2' => [TemplateId::class, '   '],
            'TemplateLanguage #1' => [TemplateLanguage::class, ''],
            'TemplateLanguage #2' => [TemplateLanguage::class, '   '],
            'TemplateTitle #1' => [TemplateTitle::class, ''],
            'TemplateTitle #2' => [TemplateTitle::class, '   '],
        ];
    }
}
