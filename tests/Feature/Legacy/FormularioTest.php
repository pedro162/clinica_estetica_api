<?php

namespace Tests\Feature\Legacy;

use App\Formulario;
use App\FormularioGrupo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class FormularioTest extends LegacyCrudTestCase
{
    protected function prefix(): string
    {
        return 'formulario';
    }

    protected function model(): string
    {
        return Formulario::class;
    }

    protected function storePayload(): array
    {
        return [
            'name' => 'Anamnese facial',
            'grupos' => [
                ['name' => 'Histórico', 'nr_ordem' => 1],
                ['name' => 'Hábitos', 'nr_ordem' => 2],
            ],
        ];
    }

    protected function storedAttributes(): array
    {
        return ['name' => 'Anamnese facial', 'active' => 'yes'];
    }

    protected function updatePayload(Model $record): array
    {
        return ['name' => 'Anamnese corporal', 'grupos' => []];
    }

    protected function updatedAttributes(Model $record): array
    {
        return ['name' => 'Anamnese corporal', 'user_update_id' => $this->user->id];
    }

    protected function invalidPayload(): array
    {
        return ['name' => ''];
    }

    protected function invalidStatus(): int
    {
        return JsonResponse::HTTP_NOT_FOUND;
    }

    protected function unknownRecordStatus(): int
    {
        return JsonResponse::HTTP_NOT_FOUND;
    }

    public function testStoreCreatesTheGroups(): void
    {
        $record = $this->createRecord();

        $this->assertSame(
            ['Histórico', 'Hábitos'],
            FormularioGrupo::where('formulario_id', $record->id)->orderBy('nr_ordem')->pluck('name')->all()
        );
    }

    public function testStoreRequiresAtLeastOneGroup(): void
    {
        $this->postJson($this->url('store'), ['name' => 'Sem grupos'])
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND)
            ->assertJsonPath('mensagem', __('form.groups_required'));
    }

    public function testStoreRequiresTheGroupName(): void
    {
        $this->postJson($this->url('store'), ['name' => 'Formulário', 'grupos' => [['name' => ' ', 'nr_ordem' => 1]]])
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND)
            ->assertJsonPath('mensagem', __('form.items_without_name'));
    }

    public function testUpdateKeepsSentGroupsAndDeactivatesTheOthers(): void
    {
        $record = $this->createRecord();
        [$kept, $removed] = FormularioGrupo::where('formulario_id', $record->id)->orderBy('nr_ordem')->get()->all();

        $this->putJson($this->url('update', $record->id), [
            'name' => 'Anamnese facial',
            'grupos' => [
                ['id' => $kept->id, 'name' => 'Histórico clínico', 'nr_ordem' => 1],
                ['name' => 'Expectativas', 'nr_ordem' => 3],
            ],
        ])->assertOk();

        $this->assertDatabaseHas($kept->getTable(), ['id' => $kept->id, 'name' => 'Histórico clínico', 'active' => 'yes']);
        $this->assertDatabaseHas($removed->getTable(), ['id' => $removed->id, 'active' => 'no']);
        $this->assertDatabaseHas($kept->getTable(), ['formulario_id' => $record->id, 'name' => 'Expectativas', 'active' => 'yes']);
    }

    public function testUpdateOfAnUnknownRecordFails(): void
    {
        $this->putJson($this->url('update', 999999), $this->updatePayload(new Formulario()))
            ->assertStatus(JsonResponse::HTTP_NOT_FOUND);
    }
}
