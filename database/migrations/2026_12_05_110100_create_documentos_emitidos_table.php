<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documentos compartilhados por link (recibos, fichas, atestados...).
     * Cada envio gera um registro: guarda o HTML enviado, o canal, o destino e um
     * link de acesso com validade. O token do link é guardado apenas como hash.
     */
    public function up(): void
    {
        Schema::create('documentos_emitidos', function (Blueprint $table) {
            $table->id();

            $table->string('tipo', 50)->index();
            $table->string('referencia', 100)->nullable()->default(null);
            $table->bigInteger('referencia_id')->unsigned()->nullable()->default(null);
            $table->index(['referencia', 'referencia_id']);
            $table->bigInteger('pessoa_id')->unsigned()->nullable()->default(null);
            $table->foreign('pessoa_id')->references('id')->on('pessoas')->onUpdate('cascade');
            $table->string('titulo');
            $table->longText('html');

            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->unsignedInteger('acessos')->default(0);
            $table->timestamp('ultimo_acesso_at')->nullable()->default(null);

            $table->enum('canal', ['email', 'whatsapp', 'link'])->default('link');
            $table->string('destino')->nullable()->default(null);

            $table->bigInteger('user_id')->unsigned();
            $table->foreign('user_id')->references('id')->on('users')->onUpdate('cascade');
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
        Schema::dropIfExists('documentos_emitidos');
    }
};
