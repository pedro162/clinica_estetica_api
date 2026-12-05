<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Atestados e declarações emitidos pela clínica (comparecimento, afastamento,
     * acompanhante, aptidão...). O texto final fica gravado em `texto`, para que a
     * reimpressão seja idêntica ao que foi emitido.
     */
    public function up(): void
    {
        Schema::create('atestados', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('pessoa_id')->unsigned()->comment('Cliente / paciente');
            $table->foreign('pessoa_id')->references('id')->on('pessoas')->onUpdate('cascade');
            $table->bigInteger('profissional_id')->unsigned()->nullable()->default(null);
            $table->foreign('profissional_id')->references('id')->on('profissionals')->onUpdate('cascade');
            $table->bigInteger('filial_id')->unsigned()->nullable()->default(null);
            $table->foreign('filial_id')->references('id')->on('filials')->onUpdate('cascade');
            $table->bigInteger('atendimento_id')->unsigned()->nullable()->default(null)->index();

            $table->enum('tipo', ['comparecimento', 'afastamento', 'acompanhante', 'aptidao', 'outro'])->index();
            $table->date('dt_atendimento')->index();
            $table->time('hr_inicio')->nullable()->default(null);
            $table->time('hr_fim')->nullable()->default(null);
            $table->date('dt_inicio_afastamento')->nullable()->default(null);
            $table->unsignedSmallInteger('dias_afastamento')->nullable()->default(null);
            $table->string('cid', 20)->nullable()->default(null);
            $table->enum('exibir_cid', ['yes', 'no'])->default('no')->comment('CID só aparece com autorização do paciente');
            $table->string('acompanhante_nome')->nullable()->default(null);
            $table->string('acompanhante_documento', 50)->nullable()->default(null);
            $table->string('acompanhante_parentesco', 100)->nullable()->default(null);
            $table->text('texto');
            $table->string('registro_profissional', 150)->nullable()->default(null)->comment('Conselho/registro exibido no carimbo');
            $table->string('local_emissao', 150)->nullable()->default(null);

            $table->enum('status', ['emitido', 'cancelado'])->default('emitido')->index();
            $table->string('ds_cancelamento', 500)->nullable()->default(null);
            $table->timestamp('dt_cancelamento')->nullable()->default(null);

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
        Schema::dropIfExists('atestados');
    }
};
