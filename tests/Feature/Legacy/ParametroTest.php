<?php

namespace Tests\Feature\Legacy;

use App\Parametro;
use Illuminate\Database\Eloquent\Model;

class ParametroTest extends LegacyCrudTestCase
{
    protected function prefix(): string
    {
        return 'parametro';
    }

    protected function model(): string
    {
        return Parametro::class;
    }

    protected function storePayload(): array
    {
        return ['name' => 'Dias de carência', 'type' => 'user', 'vrMin' => 0, 'vrMax' => 30];
    }

    protected function storedAttributes(): array
    {
        return ['name' => 'Dias de carência', 'type' => 'user', 'active' => 'yes', 'user_id' => $this->user->id];
    }

    protected function updatePayload(Model $record): array
    {
        return ['name' => 'Dias de tolerância', 'type' => 'user', 'vrMin' => 1, 'vrMax' => 10];
    }

    protected function updatedAttributes(Model $record): array
    {
        return ['name' => 'Dias de tolerância', 'user_update_id' => $this->user->id];
    }

    protected function unknownRecordStatus(): int
    {
        return 404;
    }

    protected function invalidPayload(): array
    {
        return ['name' => 'Faixa', 'type' => 'user', 'vrMin' => 10, 'vrMax' => 5];
    }
}
