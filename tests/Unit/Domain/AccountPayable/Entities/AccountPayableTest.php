<?php

namespace Tests\Unit\Domain\AccountPayable\Entities;

use App\Domain\AccountPayable\Entities\AccountPayable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AccountPayableTest extends TestCase
{
    public function testBuildsFromCommandPropertiesAndMapsToColumns(): void
    {
        $entity = AccountPayable::buildEntity([
            'id' => '15',
            'personId' => '3',
            'category' => 'aluguel',
            'status' => 'aberto',
            'netValue' => '1234.5',
            'dueDate' => '2026-12-10 00:00:00',
            'description' => 'Aluguel',
            'userId' => 7,
        ]);

        $this->assertSame([
            'id' => '15',
            'status' => 'aberto',
            'categoria' => 'aluguel',
            'user_id' => '7',
            'vrLiquido' => '1234.50',
            'dtVencimento' => '2026-12-10',
            'pessoa_id' => '3',
            'descricao' => 'Aluguel',
        ], $entity->toArray());
    }

    public function testAcceptsTableColumnsAndOmitsMissingFields(): void
    {
        $data = AccountPayable::buildEntity(['vrPago' => '0', 'forma_pagamento_id' => '2'])->toArray();

        $this->assertSame(['vrPago' => '0.00', 'forma_pagamento_id' => '2'], $data);
    }

    /**
     * @return array<string, array{0: array<string, string>}>
     */
    public static function invalidData(): array
    {
        return [
            'negative amount' => [['netValue' => '-1']],
            'non numeric amount' => [['grossValue' => 'abc']],
            'unknown status' => [['status' => 'cancelado']],
            'unknown category' => [['category' => 'viagem']],
            'invalid date' => [['dueDate' => '10/12/2026']],
            'invalid id' => [['id' => 'abc']],
        ];
    }

    /**
     * @param array<string, string> $data
     */
    #[DataProvider('invalidData')]
    public function testRejectsInvalidValues(array $data): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AccountPayable::buildEntity($data);
    }
}
