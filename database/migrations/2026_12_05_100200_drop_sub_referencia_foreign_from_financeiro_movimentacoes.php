<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * sub_referencia/sub_referencia_id passam a ser polimórficos (conta_receber_items ou conta_pagar_items):
     * a chave estrangeira fixa em conta_receber_items impediria registrar as movimentações dos pagamentos.
     */
    public function up(): void
    {
        Schema::table('financeiro_movimentacoes', function (Blueprint $table) {
            // O índice criado junto com a chave estrangeira é mantido pelo MySQL.
            $table->dropForeign('financeiro_movimentacoes_sub_referencia_id_foreign');
        });
    }

    public function down(): void
    {
        Schema::table('financeiro_movimentacoes', function (Blueprint $table) {
            $table->foreign('sub_referencia_id')->references('id')->on('conta_receber_items')
                ->onDelete('cascade')->onUpdate('cascade');
        });
    }
};
