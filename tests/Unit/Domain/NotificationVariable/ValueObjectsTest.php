<?php

namespace Tests\Unit\Domain\NotificationVariable;

use App\Domain\NotificationVariable\ValueObjects\NotificationId;
use App\Domain\NotificationVariable\ValueObjects\NotificationVariableId;
use App\Domain\NotificationVariable\ValueObjects\NotificationVariableSyntax;
use App\Domain\NotificationVariable\ValueObjects\NotificationVariableTemplateVariableId;
use App\Domain\NotificationVariable\ValueObjects\NotificationVariableValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio NotificationVariable.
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
            'NotificationId #1' => [NotificationId::class, 'Valor de teste', 'Valor de teste'],
            'NotificationVariableId #1' => [NotificationVariableId::class, 'Valor de teste', 'Valor de teste'],
            'NotificationVariableSyntax #1' => [NotificationVariableSyntax::class, 'Valor de teste', 'Valor de teste'],
            'NotificationVariableTemplateVariableId #1' => [NotificationVariableTemplateVariableId::class, 'Valor de teste', 'Valor de teste'],
            'NotificationVariableValue #1' => [NotificationVariableValue::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'NotificationId #1' => [NotificationId::class, ''],
            'NotificationId #2' => [NotificationId::class, '   '],
            'NotificationVariableId #1' => [NotificationVariableId::class, ''],
            'NotificationVariableId #2' => [NotificationVariableId::class, '   '],
            'NotificationVariableSyntax #1' => [NotificationVariableSyntax::class, ''],
            'NotificationVariableSyntax #2' => [NotificationVariableSyntax::class, '   '],
            'NotificationVariableTemplateVariableId #1' => [NotificationVariableTemplateVariableId::class, ''],
            'NotificationVariableTemplateVariableId #2' => [NotificationVariableTemplateVariableId::class, '   '],
            'NotificationVariableValue #1' => [NotificationVariableValue::class, ''],
            'NotificationVariableValue #2' => [NotificationVariableValue::class, '   '],
        ];
    }
}
