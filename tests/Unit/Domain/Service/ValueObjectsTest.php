<?php

namespace Tests\Unit\Domain\Service;

use App\Domain\Service\ValueObjects\ServiceDescription;
use App\Domain\Service\ValueObjects\ServiceId;
use App\Domain\Service\ValueObjects\ServiceName;
use App\Domain\Service\ValueObjects\ServiceType;
use App\Domain\Service\ValueObjects\ServiceUnit;
use App\Domain\Service\ValueObjects\ServiceValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Service.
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
            'ServiceDescription #1' => [ServiceDescription::class, 'Valor de teste', 'Valor de teste'],
            'ServiceId #1' => [ServiceId::class, '0', '0'],
            'ServiceId #2' => [ServiceId::class, '15', '15'],
            'ServiceName #1' => [ServiceName::class, 'Valor de teste', 'Valor de teste'],
            'ServiceType #1' => [ServiceType::class, 'mensalidade', 'mensalidade'],
            'ServiceType #2' => [ServiceType::class, 'outros', 'outros'],
            'ServiceType #3' => [ServiceType::class, '', ''],
            'ServiceUnit #1' => [ServiceUnit::class, 'Valor de teste', 'Valor de teste'],
            'ServiceValue #1' => [ServiceValue::class, 0.0, '0'],
            'ServiceValue #2' => [ServiceValue::class, 10.5, '10.5'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'ServiceDescription #1' => [ServiceDescription::class, ''],
            'ServiceDescription #2' => [ServiceDescription::class, '   '],
            'ServiceId #1' => [ServiceId::class, '-1'],
            'ServiceName #1' => [ServiceName::class, ''],
            'ServiceName #2' => [ServiceName::class, '   '],
            'ServiceType #1' => [ServiceType::class, 'valor_invalido'],
            'ServiceUnit #1' => [ServiceUnit::class, ''],
            'ServiceUnit #2' => [ServiceUnit::class, '   '],
            'ServiceValue #1' => [ServiceValue::class, -0.01],
        ];
    }
}
