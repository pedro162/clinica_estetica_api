<?php

namespace Tests\Unit\Application\Commands\AccountPayable;

use App\Application\Commands\AccountPayable\CreateAccountPayableCommand;
use App\Application\Commands\AccountPayableItem\CreateAccountPayableItemCommand;
use PHPUnit\Framework\TestCase;

class CreateAccountPayableCommandTest extends TestCase
{
    public function testMapsApiKeysToPropertiesAndNormalizesMoney(): void
    {
        $command = CreateAccountPayableCommand::build([
            'id' => 9,
            'pessoa_id' => '4',
            'categoria' => 'impostos',
            'vrLiquido' => '1.234,56',
            'vrJuros' => 0,
            'descricao' => '  DAS  ',
            'documento' => '',
            'caixa_id' => null,
            'campo_desconhecido' => 'x',
        ]);

        $this->assertSame([
            'id' => '9',
            'personId' => '4',
            'category' => 'impostos',
            'description' => 'DAS',
            'netValue' => '1234.56',
            'interestValue' => '0',
        ], $command->getDataProperties());
        $this->assertSame('9', $command->getId());
        $this->assertNull($command->get('cashboxId'));
    }

    public function testItemCommandUsesItemColumns(): void
    {
        $command = CreateAccountPayableItemCommand::build([
            'conta_pagar_id' => 3,
            'forma_pagamentos_id' => 2,
            'ds_estorno' => 'Duplicado',
            'categoria' => 'aluguel',
        ]);

        $this->assertSame([
            'payableAccountId' => '3',
            'reversalDescription' => 'Duplicado',
            'paymentMethodId' => '2',
        ], $command->getDataProperties());
    }
}
