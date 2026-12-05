<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\ContaPagar;
use App\Filial;
use App\FormaPagamento;
use App\Pessoa;
use App\PlanoPagamento;
use App\SimpleTenantDatabase;
use App\User;
use Faker\Generator as Faker;

$factory->define(ContaPagar::class, function (Faker $faker) {
    $dueDate = $faker->dateTimeBetween('-10 days', '+30 days')->format('Y-m-d');
    $amount = $faker->numberBetween(10, 5000);

    return [
        'referencia_id' => null,
        'referencia' => null,
        'pessoa_id' => Pessoa::first() ? Pessoa::first()->id : factory(Pessoa::class)->create()->id,
        'filial_id' => Filial::first() ? Filial::first()->id : factory(Filial::class)->create()->id,
        'categoria' => $faker->randomElement(ContaPagar::CATEGORIAS),
        'descricao' => $faker->sentence(3),
        'documento' => $faker->numerify('NF-#####'),
        'dtVencimentoOriginal' => $dueDate,
        'dtVencimento' => $dueDate,
        'vrBruto' => $amount,
        'vrLiquido' => $amount,
        'vrDevolvido' => 0,
        'vrPago' => 0,
        'vrTaxa' => 0,
        'vrDesconto' => 0,
        'vrJuros' => 0,
        'forma_pagamento_id' => FormaPagamento::first() ? FormaPagamento::first()->id : factory(FormaPagamento::class)->create()->id,
        'plano_pagamento_id' => PlanoPagamento::first() ? PlanoPagamento::first()->id : factory(PlanoPagamento::class)->create()->id,
        'operador_financeiro_id' => null,
        'responsavel_id' => null,
        'status' => 'aberto',
        'importacao_dados' => 'no',
        'user_id' => User::first() ? User::first()->id : factory(User::class)->create()->id,
        'user_update_id' => null,
        'active' => 'yes',
        'tenant_id' => SimpleTenantDatabase::first() ? SimpleTenantDatabase::first()->id : factory(SimpleTenantDatabase::class)->create()->id,
    ];
});
