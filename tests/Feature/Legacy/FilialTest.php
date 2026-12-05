<?php

namespace Tests\Feature\Legacy;

use App\Filial;
use App\Pessoa;
use Illuminate\Database\Eloquent\Model;

class FilialTest extends LegacyCrudTestCase
{
    private ?Pessoa $pessoa = null;

    protected function prefix(): string
    {
        return 'filial';
    }

    protected function model(): string
    {
        return Filial::class;
    }

    /** Cada filial pertence a uma pessoa diferente. */
    protected function storePayload(): array
    {
        $this->pessoa = factory(Pessoa::class)->create(['active' => 'yes']);

        return ['pessoa_id' => $this->pessoa->id, 'dsAtividade' => 'servico', 'dsTextoContrato' => 'Contrato padrão'];
    }

    protected function storedAttributes(): array
    {
        return ['pessoa_id' => $this->pessoa->id, 'dsAtividade' => 'servico', 'dsTextoContrato' => 'Contrato padrão', 'active' => 'yes'];
    }

    protected function updatePayload(Model $record): array
    {
        return ['pessoa_id' => $record->pessoa_id, 'dsAtividade' => 'comercio', 'dsTextoContrato' => 'Contrato revisado'];
    }

    protected function updatedAttributes(Model $record): array
    {
        return $this->updatePayload($record) + ['user_update_id' => $this->user->id];
    }

    protected function invalidPayload(): array
    {
        return ['dsAtividade' => 'servico'];
    }

    public function testStoreRejectsAPersonThatAlreadyHasABranch(): void
    {
        $record = $this->createRecord();

        $this->postJson($this->url('store'), ['pessoa_id' => $record->pessoa_id])
            ->assertStatus(400)
            ->assertJsonPath('mensagem', __('branch.person_already_has_branch'));
    }

    public function testStoreRejectsAnUnknownPerson(): void
    {
        $this->postJson($this->url('store'), ['pessoa_id' => 999999])
            ->assertStatus(400)
            ->assertJsonPath('mensagem', __('messages.person_not_identified'));
    }

    public function testUpdateRejectsAPersonOfAnotherBranch(): void
    {
        $record = $this->createRecord();
        $other = $this->createRecord();

        $this->putJson($this->url('update', $record->id), ['pessoa_id' => $other->pessoa_id])
            ->assertStatus(400)
            ->assertJsonPath('mensagem', __('branch.branch_already_has_person'));
    }
}
