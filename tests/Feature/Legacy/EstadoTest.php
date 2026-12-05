<?php

namespace Tests\Feature\Legacy;

use App\Estado;
use App\Pais;
use Illuminate\Database\Eloquent\Model;

class EstadoTest extends LegacyCrudTestCase
{
    private Pais $pais;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pais = factory(Pais::class)->create(['active' => 'yes']);
    }

    protected function prefix(): string
    {
        return 'estado';
    }

    protected function model(): string
    {
        return Estado::class;
    }

    protected function storePayload(): array
    {
        return ['nmEStado' => 'Minas Gerais', 'codEstado' => '31', 'sigla' => 'MG', 'padrao' => 'no', 'pais_id' => $this->pais->id];
    }

    protected function updatePayload(Model $record): array
    {
        return ['nmEStado' => 'São Paulo', 'codEstado' => '35', 'sigla' => 'SP', 'padrao' => 'no', 'pais_id' => $this->pais->id];
    }

    protected function invalidPayload(): array
    {
        return ['nmEStado' => 'Minas Gerais', 'codEstado' => '31', 'sigla' => 'MGS', 'padrao' => 'no', 'pais_id' => $this->pais->id];
    }

    protected function unknownRecordStatus(): int
    {
        return 404;
    }

    public function testStoreRejectsAnUnknownCountry(): void
    {
        $this->postJson($this->url('store'), ['pais_id' => 999999] + $this->storePayload())
            ->assertStatus(400);
    }
}
