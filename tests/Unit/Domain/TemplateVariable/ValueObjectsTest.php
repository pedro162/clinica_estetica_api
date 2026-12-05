<?php

namespace Tests\Unit\Domain\TemplateVariable;

use App\Domain\TemplateVariable\ValueObjects\TemplateVariableId;
use App\Domain\TemplateVariable\ValueObjects\TemplateVariableSyntax;
use App\Domain\TemplateVariable\ValueObjects\TemplateVariableTemplateId;
use App\Domain\TemplateVariable\ValueObjects\TemplateVariableValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio TemplateVariable.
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
            'TemplateVariableId #1' => [TemplateVariableId::class, 'Valor de teste', 'Valor de teste'],
            'TemplateVariableSyntax #1' => [TemplateVariableSyntax::class, 'Valor de teste', 'Valor de teste'],
            'TemplateVariableTemplateId #1' => [TemplateVariableTemplateId::class, 'Valor de teste', 'Valor de teste'],
            'TemplateVariableValue #1' => [TemplateVariableValue::class, 'valor livre', 'valor livre'],
            'TemplateVariableValue #2' => [TemplateVariableValue::class, '', ''],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'TemplateVariableId #1' => [TemplateVariableId::class, ''],
            'TemplateVariableId #2' => [TemplateVariableId::class, '   '],
            'TemplateVariableSyntax #1' => [TemplateVariableSyntax::class, ''],
            'TemplateVariableSyntax #2' => [TemplateVariableSyntax::class, '   '],
            'TemplateVariableTemplateId #1' => [TemplateVariableTemplateId::class, ''],
            'TemplateVariableTemplateId #2' => [TemplateVariableTemplateId::class, '   '],
        ];
    }
}
