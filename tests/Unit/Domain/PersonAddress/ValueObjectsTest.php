<?php

namespace Tests\Unit\Domain\PersonAddress;

use App\Domain\PersonAddress\ValueObjects\PersonAddressBlock;
use App\Domain\PersonAddress\ValueObjects\PersonAddressCity;
use App\Domain\PersonAddress\ValueObjects\PersonAddressComplement;
use App\Domain\PersonAddress\ValueObjects\PersonAddressId;
use App\Domain\PersonAddress\ValueObjects\PersonAddressImportance;
use App\Domain\PersonAddress\ValueObjects\PersonAddressNeighborHood;
use App\Domain\PersonAddress\ValueObjects\PersonAddressNumber;
use App\Domain\PersonAddress\ValueObjects\PersonAddressPostalCode;
use App\Domain\PersonAddress\ValueObjects\PersonAddressState;
use App\Domain\PersonAddress\ValueObjects\PersonAddressStreet;
use App\Domain\PersonAddress\ValueObjects\PersonAddressType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio PersonAddress.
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
            'PersonAddressBlock #1' => [PersonAddressBlock::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressCity #1' => [PersonAddressCity::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressComplement #1' => [PersonAddressComplement::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressId #1' => [PersonAddressId::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressImportance #1' => [PersonAddressImportance::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressNeighborHood #1' => [PersonAddressNeighborHood::class, 'valor livre', 'valor livre'],
            'PersonAddressNeighborHood #2' => [PersonAddressNeighborHood::class, '', ''],
            'PersonAddressNumber #1' => [PersonAddressNumber::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressPostalCode #1' => [PersonAddressPostalCode::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressState #1' => [PersonAddressState::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressStreet #1' => [PersonAddressStreet::class, 'Valor de teste', 'Valor de teste'],
            'PersonAddressType #1' => [PersonAddressType::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'PersonAddressBlock #1' => [PersonAddressBlock::class, ''],
            'PersonAddressBlock #2' => [PersonAddressBlock::class, '   '],
            'PersonAddressCity #1' => [PersonAddressCity::class, ''],
            'PersonAddressCity #2' => [PersonAddressCity::class, '   '],
            'PersonAddressComplement #1' => [PersonAddressComplement::class, ''],
            'PersonAddressComplement #2' => [PersonAddressComplement::class, '   '],
            'PersonAddressId #1' => [PersonAddressId::class, ''],
            'PersonAddressId #2' => [PersonAddressId::class, '   '],
            'PersonAddressImportance #1' => [PersonAddressImportance::class, ''],
            'PersonAddressImportance #2' => [PersonAddressImportance::class, '   '],
            'PersonAddressNumber #1' => [PersonAddressNumber::class, ''],
            'PersonAddressNumber #2' => [PersonAddressNumber::class, '   '],
            'PersonAddressPostalCode #1' => [PersonAddressPostalCode::class, ''],
            'PersonAddressPostalCode #2' => [PersonAddressPostalCode::class, '   '],
            'PersonAddressState #1' => [PersonAddressState::class, ''],
            'PersonAddressState #2' => [PersonAddressState::class, '   '],
            'PersonAddressStreet #1' => [PersonAddressStreet::class, ''],
            'PersonAddressStreet #2' => [PersonAddressStreet::class, '   '],
            'PersonAddressType #1' => [PersonAddressType::class, ''],
            'PersonAddressType #2' => [PersonAddressType::class, '   '],
        ];
    }
}
