<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\ContaPagar;
use App\ContaPagarItem;
use App\SimpleTenantDatabase;
use App\User;
use Faker\Generator as Faker;

$factory->define(ContaPagarItem::class, function (Faker $faker) {
    $amount = $faker->numberBetween(10, 500);

    return [
        'conta_pagar_id' => factory(ContaPagar::class)->create()->id,
        'documento' => null,
        'dtPagamento' => null,
        'dtBaixa' => null,
        'descricao' => $faker->sentence(3),
        'ds_estorno' => null,
        'vrBruto' => $amount,
        'vrLiquido' => $amount,
        'vrDevolvido' => 0,
        'vrPago' => 0,
        'vrTaxa' => 0,
        'vrDesconto' => 0,
        'vrJuros' => 0,
        'status' => 'aberto',
        'caixa_id' => null,
        'tpBaixa' => 'user',
        'rashBaixa' => null,
        'user_id' => User::first() ? User::first()->id : factory(User::class)->create()->id,
        'user_update_id' => null,
        'active' => 'yes',
        'tenant_id' => SimpleTenantDatabase::first() ? SimpleTenantDatabase::first()->id : factory(SimpleTenantDatabase::class)->create()->id,
    ];
});
