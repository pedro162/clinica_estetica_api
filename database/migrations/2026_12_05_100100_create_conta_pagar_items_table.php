<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pagamentos (baixas) do contas a pagar. Espelha conta_receber_items.
     */
    public function up(): void
    {
        Schema::create('conta_pagar_items', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('conta_pagar_id')->unsigned();
            $table->foreign('conta_pagar_id')->references('id')->on('conta_pagars')
                ->onUpdate('cascade')->onDelete('cascade');
            $table->string('documento')->nullable()->default(null);
            $table->dateTime('dtPagamento')->nullable()->default(null);
            $table->dateTime('dtBaixa')->nullable()->default(null)->index();
            $table->string('descricao')->nullable()->default(null);
            $table->string('ds_estorno')->nullable()->default(null);
            $table->decimal('vrBruto', 10, 3)->default(0);
            $table->decimal('vrLiquido', 10, 3)->default(0);
            $table->decimal('vrDevolvido', 10, 3)->default(0);
            $table->decimal('vrPago', 10, 3)->default(0);
            $table->decimal('vrTaxa', 10, 3)->default(0);
            $table->decimal('vrDesconto', 10, 3)->default(0);
            $table->decimal('vrJuros', 10, 3)->default(0);
            $table->enum('status', ['aberto', 'pago', 'estornado', 'devolvido'])->default('aberto')->index();
            $table->bigInteger('forma_pagamentos_id')->unsigned()->nullable()->default(null);
            $table->foreign('forma_pagamentos_id')->references('id')->on('forma_pagamentos')->onUpdate('cascade');
            $table->bigInteger('plano_pagamento_id')->unsigned()->nullable()->default(null);
            $table->foreign('plano_pagamento_id')->references('id')->on('plano_pagamentos')->onUpdate('cascade');
            $table->bigInteger('operador_financeiro_id')->unsigned()->nullable()->default(null);
            $table->foreign('operador_financeiro_id')->references('id')->on('operador_financeiros')->onUpdate('cascade');
            $table->bigInteger('caixa_id')->unsigned()->nullable()->default(null);
            $table->foreign('caixa_id')->references('id')->on('caixas')->onUpdate('cascade');
            $table->enum('tpBaixa', ['system', 'user'])->default('user');
            $table->string('rashBaixa')->nullable()->default(null)->index();
            $table->bigInteger('pessoa_baixa_id')->unsigned()->nullable()->default(null);
            $table->bigInteger('pessoa_estorno_id')->unsigned()->nullable()->default(null);
            $table->bigInteger('pessoa_devolucao_id')->unsigned()->nullable()->default(null);
            $table->bigInteger('user_id')->unsigned();
            $table->foreign('user_id')->references('id')->on('users')->onUpdate('cascade');
            $table->bigInteger('user_update_id')->unsigned()->nullable()->default(null);
            $table->enum('active', ['yes', 'no'])->default('yes');
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->foreign('tenant_id')->references('id')->on('simple_tenant_databases')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conta_pagar_items');
    }
};
