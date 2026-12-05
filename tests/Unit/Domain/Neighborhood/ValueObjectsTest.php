<?php

namespace Tests\Unit\Domain\Neighborhood;

use App\Domain\Neighborhood\ValueObjects\NeighborhoodCityId;
use App\Domain\Neighborhood\ValueObjects\NeighborhoodIbgeCode;
use App\Domain\Neighborhood\ValueObjects\NeighborhoodId;
use App\Domain\Neighborhood\ValueObjects\NeighborhoodName;
use App\Domain\Neighborhood\ValueObjects\NeighborhoodZipCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Neighborhood.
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
            'NeighborhoodCityId #1' => [NeighborhoodCityId::class, 'valor livre', 'valor livre'],
            'NeighborhoodCityId #2' => [NeighborhoodCityId::class, '', ''],
            'NeighborhoodIbgeCode #1' => [NeighborhoodIbgeCode::class, 'valor livre', 'valor livre'],
            'NeighborhoodIbgeCode #2' => [NeighborhoodIbgeCode::class, '', ''],
            'NeighborhoodId #1' => [NeighborhoodId::class, 'valor livre', 'valor livre'],
            'NeighborhoodId #2' => [NeighborhoodId::class, '', ''],
            'NeighborhoodName #1' => [NeighborhoodName::class, 'valor livre', 'valor livre'],
            'NeighborhoodName #2' => [NeighborhoodName::class, '', ''],
            'NeighborhoodZipCode #1' => [NeighborhoodZipCode::class, 'valor livre', 'valor livre'],
            'NeighborhoodZipCode #2' => [NeighborhoodZipCode::class, '', ''],
        ];
    }
}
