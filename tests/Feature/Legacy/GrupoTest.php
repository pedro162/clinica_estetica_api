<?php

namespace Tests\Feature\Legacy;

use App\Grupo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Testing\TestResponse;

class GrupoTest extends LegacyCrudTestCase
{
    protected function prefix(): string
    {
        return 'grupo';
    }

    protected function model(): string
    {
        return Grupo::class;
    }

    protected function storePayload(): array
    {
        return ['name' => 'Tratamentos corporais', 'descricao' => 'Procedimentos corporais'];
    }

    protected function updatePayload(Model $record): array
    {
        return ['name' => 'Tratamentos faciais', 'descricao' => 'Procedimentos faciais'];
    }

    protected function invalidPayload(): array
    {
        return ['name' => '', 'descricao' => str_repeat('x', 256)];
    }

    /** O json do grupo responde em "registro" (formato consumido pelo frontend). */
    protected function listedIds(TestResponse $response): array
    {
        return array_map(fn ($record) => (int) $record['id'], $response->json('registro') ?? []);
    }

    public function testJsonFiltersByName(): void
    {
        $record = $this->createRecord();

        $response = $this->getJson($this->url('json') . '?name=corporais')->assertCreated();

        $this->assertContains($record->id, $this->listedIds($response));
    }
}
