<?php

namespace Tests\Feature\Legacy;

use App\Especialidade;
use App\Filial;
use App\Pessoa;
use App\Profissional;
use Illuminate\Database\Eloquent\Model;

class ProfissionalTest extends LegacyCrudTestCase
{
    private Filial $filial;

    private Especialidade $especialidade;

    private ?Pessoa $pessoa = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filial = factory(Filial::class)->create();
        $this->especialidade = Especialidade::create(['name' => 'Biomedicina', 'user_id' => $this->user->id, 'active' => 'yes']);
    }

    protected function prefix(): string
    {
        return 'profissional';
    }

    protected function model(): string
    {
        return Profissional::class;
    }

    protected function storePayload(): array
    {
        $this->pessoa = factory(Pessoa::class)->create(['active' => 'yes']);

        return ['pessoa_id' => $this->pessoa->id, 'filial_id' => $this->filial->id];
    }

    protected function storedAttributes(): array
    {
        return ['pessoa_id' => $this->pessoa->id, 'filial_id' => $this->filial->id, 'active' => 'yes', 'user_id' => $this->user->id];
    }

    protected function updatePayload(Model $record): array
    {
        return ['pessoa_id' => $record->pessoa_id] + $this->specialtyPayload('CRBM-2', '2026-01-10', '2028-01-10');
    }

    protected function updatedAttributes(Model $record): array
    {
        return ['user_update_id' => $this->user->id];
    }

    protected function invalidPayload(): array
    {
        return ['filial_id' => 1];
    }

    private function specialtyPayload(string $document, string $issuedAt, string $expiresAt): array
    {
        return [
            'especialidade_id' => $this->especialidade->id,
            'nr_doc' => $document,
            'dt_emiss_doc' => $issuedAt,
            'dt_vencimento_doc' => $expiresAt,
            'org_expedidor' => 'CRBM',
        ];
    }

    public function testStoreLinksTheSpecialty(): void
    {
        $response = $this->postJson($this->url('store'), $this->storePayload() + $this->specialtyPayload('CRBM-1', '2025-01-10', '2027-01-10'))
            ->assertOk();

        $this->assertDatabaseHas('espec_prof', [
            'profissional_id' => $response->json('mensagem.id'),
            'especialidade_id' => $this->especialidade->id,
            'nr_doc' => 'CRBM-1',
            'org_expedidor' => 'CRBM',
        ]);
    }

    public function testStoreRejectsAnUnknownSpecialty(): void
    {
        $before = Profissional::count();

        $this->postJson($this->url('store'), ['especialidade_id' => 999999] + $this->storePayload() + $this->specialtyPayload('X', '2025-01-10', '2027-01-10'))
            ->assertStatus(400);

        $this->assertSame($before, Profissional::count());
    }

    public function testUpdateReplacesTheSpecialtyDocument(): void
    {
        $response = $this->postJson($this->url('store'), $this->storePayload() + $this->specialtyPayload('CRBM-1', '2025-01-10', '2027-01-10'));
        $id = $response->json('mensagem.id');

        $this->putJson($this->url('update', $id), ['pessoa_id' => $this->pessoa->id] + $this->specialtyPayload('CRBM-2', '2026-01-10', '2028-01-10'))
            ->assertOk();

        $this->assertDatabaseMissing('espec_prof', ['profissional_id' => $id, 'nr_doc' => 'CRBM-1']);
        $this->assertDatabaseHas('espec_prof', ['profissional_id' => $id, 'nr_doc' => 'CRBM-2']);
    }

    public function testUpdateOfAnUnknownRecordFails(): void
    {
        $this->putJson($this->url('update', 999999), ['pessoa_id' => 1])->assertStatus(400);
    }
}
