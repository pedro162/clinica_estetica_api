<?php

namespace Tests\Feature\Legacy;

use App\Especialidade;
use Illuminate\Database\Eloquent\Model;

class EspecialidadeTest extends LegacyCrudTestCase
{
    protected function prefix(): string
    {
        return 'especialidade';
    }

    protected function model(): string
    {
        return Especialidade::class;
    }

    protected function storePayload(): array
    {
        return ['name' => 'Dermatologia'];
    }

    protected function updatePayload(Model $record): array
    {
        return ['name' => 'Estética facial'];
    }

    protected function invalidPayload(): array
    {
        return ['name' => 'a'];
    }

    public function testJsonCanReturnSelectOptions(): void
    {
        $record = $this->createRecord();

        $this->getJson($this->url('json') . '?to_require=1&id=' . $record->id)
            ->assertOk()
            ->assertExactJson(['mensagem' => [['label' => 'Dermatologia', 'value' => $record->id]], 'class' => 'sucess']);
    }
}
