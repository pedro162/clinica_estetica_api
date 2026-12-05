<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contas a pagar (cabeçalho): uma linha por parcela/obrigação com o credor.
     * Espelha conta_recebers; os pagamentos ficam em conta_pagar_items.
     */
    public function up(): void
    {
        Schema::create('conta_pagars', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('referencia_id')->unsigned()->nullable()->default(null);
            $table->string('referencia')->nullable()->default(null);
            $table->bigInteger('pessoa_id')->unsigned()->comment('Fornecedor / credor');
            $table->foreign('pessoa_id')->references('id')->on('pessoas')->onUpdate('cascade');
            $table->bigInteger('filial_id')->unsigned()->nullable()->default(null);
            $table->foreign('filial_id')->references('id')->on('filials')->onUpdate('cascade');
            $table->string('categoria', 50)->default('outros')->index();
            $table->string('descricao')->nullable()->default(null);
            $table->string('documento')->nullable()->default(null);
            $table->date('dtVencimentoOriginal');
            $table->date('dtVencimento')->index();
            $table->decimal('vrBruto', 10, 3)->default(0);
            $table->decimal('vrLiquido', 10, 3)->default(0);
            $table->decimal('vrDevolvido', 10, 3)->default(0);
            $table->decimal('vrPago', 10, 3)->default(0);
            $table->decimal('vrTaxa', 10, 3)->default(0);
            $table->decimal('vrDesconto', 10, 3)->default(0);
            $table->decimal('vrJuros', 10, 3)->default(0);
            $table->bigInteger('forma_pagamento_id')->unsigned()->nullable()->default(null);
            $table->foreign('forma_pagamento_id')->references('id')->on('forma_pagamentos')->onUpdate('cascade');
            $table->bigInteger('plano_pagamento_id')->unsigned()->nullable()->default(null);
            $table->foreign('plano_pagamento_id')->references('id')->on('plano_pagamentos')->onUpdate('cascade');
            $table->bigInteger('operador_financeiro_id')->unsigned()->nullable()->default(null);
            $table->foreign('operador_financeiro_id')->references('id')->on('operador_financeiros')->onUpdate('cascade');
            $table->bigInteger('responsavel_id')->unsigned()->nullable()->default(null);
            $table->foreign('responsavel_id')->references('id')->on('pessoas')->onUpdate('cascade');
            $table->enum('status', ['aberto', 'pago', 'devolvido'])->default('aberto')->index();
            $table->enum('importacao_dados', ['yes', 'no'])->default('no');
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
        Schema::dropIfExists('conta_pagars');
    }
};
