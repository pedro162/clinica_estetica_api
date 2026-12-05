<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fichas de clientes (anamnese):
     *  - respostas longas (perguntas de texto livre) passavam de 255 caracteres;
     *  - o formulário envia "pessoa de contato", mas não havia coluna para gravá-la.
     */
    public function up(): void
    {
        Schema::table('pessoa_formulario_respostas', function (Blueprint $table) {
            $table->text('resposta')->nullable()->default(null)->change();
        });

        if (!Schema::hasColumn('pessoa_formularios', 'name_pessoa_contato')) {
            Schema::table('pessoa_formularios', function (Blueprint $table) {
                $table->string('name_pessoa_contato')->nullable()->default(null)->after('observacao');
            });
        }
    }

    public function down(): void
    {
        Schema::table('pessoa_formulario_respostas', function (Blueprint $table) {
            $table->string('resposta')->nullable()->default(null)->change();
        });

        if (Schema::hasColumn('pessoa_formularios', 'name_pessoa_contato')) {
            Schema::table('pessoa_formularios', function (Blueprint $table) {
                $table->dropColumn('name_pessoa_contato');
            });
        }
    }
};
