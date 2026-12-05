<?php

namespace Tests\Unit\Domain\Seller;

use App\Domain\Seller\ValueObjects\SellerAccessAllRcas;
use App\Domain\Seller\ValueObjects\SellerBranchId;
use App\Domain\Seller\ValueObjects\SellerCode;
use App\Domain\Seller\ValueObjects\SellerGoalFaturamento;
use App\Domain\Seller\ValueObjects\SellerGoalMargem;
use App\Domain\Seller\ValueObjects\SellerGoalPositivacao;
use App\Domain\Seller\ValueObjects\SellerId;
use App\Domain\Seller\ValueObjects\SellerPersonId;
use App\Domain\Seller\ValueObjects\SellerStatus;
use App\Domain\Seller\ValueObjects\SellerTenantId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regras de validação dos value objects do domínio Seller.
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
            'SellerAccessAllRcas #1' => [SellerAccessAllRcas::class, 'yes', 'yes'],
            'SellerAccessAllRcas #2' => [SellerAccessAllRcas::class, 'no', 'no'],
            'SellerBranchId #1' => [SellerBranchId::class, 'Valor de teste', 'Valor de teste'],
            'SellerCode #1' => [SellerCode::class, 'Valor de teste', 'Valor de teste'],
            'SellerGoalFaturamento #1' => [SellerGoalFaturamento::class, 12.5, '12.5'],
            'SellerGoalFaturamento #2' => [SellerGoalFaturamento::class, 0.0, '0'],
            'SellerGoalMargem #1' => [SellerGoalMargem::class, 12.5, '12.5'],
            'SellerGoalMargem #2' => [SellerGoalMargem::class, 0.0, '0'],
            'SellerGoalPositivacao #1' => [SellerGoalPositivacao::class, 12.5, '12.5'],
            'SellerGoalPositivacao #2' => [SellerGoalPositivacao::class, 0.0, '0'],
            'SellerId #1' => [SellerId::class, 'Valor de teste', 'Valor de teste'],
            'SellerPersonId #1' => [SellerPersonId::class, 'Valor de teste', 'Valor de teste'],
            'SellerStatus #1' => [SellerStatus::class, 'ativo', 'ativo'],
            'SellerStatus #2' => [SellerStatus::class, 'inativo', 'inativo'],
            'SellerTenantId #1' => [SellerTenantId::class, 'Valor de teste', 'Valor de teste'],
        ];
    }

    public static function invalidValues(): array
    {
        return [
            'SellerAccessAllRcas #1' => [SellerAccessAllRcas::class, 'valor_invalido'],
            'SellerBranchId #1' => [SellerBranchId::class, ''],
            'SellerBranchId #2' => [SellerBranchId::class, '   '],
            'SellerCode #1' => [SellerCode::class, ''],
            'SellerCode #2' => [SellerCode::class, '   '],
            'SellerId #1' => [SellerId::class, ''],
            'SellerId #2' => [SellerId::class, '   '],
            'SellerPersonId #1' => [SellerPersonId::class, ''],
            'SellerPersonId #2' => [SellerPersonId::class, '   '],
            'SellerStatus #1' => [SellerStatus::class, 'valor_invalido'],
            'SellerTenantId #1' => [SellerTenantId::class, ''],
            'SellerTenantId #2' => [SellerTenantId::class, '   '],
        ];
    }
}
