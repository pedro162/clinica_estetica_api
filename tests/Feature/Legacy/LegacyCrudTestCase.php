<?php

namespace Tests\Feature\Legacy;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Base dos testes dos controllers legados (Admin\*Controller) consumidos pelo frontend.
 *
 * Todos seguem o contrato:
 *   GET  /api/{prefixo}/json          -> {"mensagem": [registros]}
 *   POST /api/{prefixo}/store         -> {"mensagem": registro} | 400 com a mensagem de validação
 *   GET  /api/{prefixo}/info/{id}     -> {"mensagem": registro}
 *   PUT  /api/{prefixo}/update/{id}   -> 200 | 400 com a mensagem de validação
 *   GET  /api/{prefixo}/destroy/{id}  -> 200 e o registro deixa de estar ativo
 *
 * O teste concreto informa o prefixo, o model e os payloads.
 */
abstract class LegacyCrudTestCase extends TestCase
{
    protected User $user;

    abstract protected function prefix(): string;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Payload válido para o store. */
    abstract protected function storePayload(): array;

    /** Payload válido para o update do registro informado. */
    abstract protected function updatePayload(Model $record): array;

    /** Payload que a validação deve recusar (store e update). */
    protected function invalidPayload(): array
    {
        return [];
    }

    /** Colunas conferidas no banco depois do store (padrão: o próprio payload). */
    protected function storedAttributes(): array
    {
        return $this->storePayload();
    }

    /** Colunas conferidas no banco depois do update (padrão: o próprio payload). */
    protected function updatedAttributes(Model $record): array
    {
        return $this->updatePayload($record);
    }

    /** Status devolvido ao consultar um id inexistente. */
    protected function unknownRecordStatus(): int
    {
        return JsonResponse::HTTP_BAD_REQUEST;
    }

    /** Status devolvido quando a validação recusa o store ou o update. */
    protected function invalidStatus(): int
    {
        return JsonResponse::HTTP_BAD_REQUEST;
    }

    /** Cria um registro ativo (padrão: pelo próprio endpoint de store). */
    protected function createRecord(): Model
    {
        $response = $this->postJson($this->url('store'), $this->storePayload())->assertSuccessful();
        $modelClass = $this->model();

        return $modelClass::findOrFail($response->json('mensagem.id'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = factory(User::class)->create();
        Passport::actingAs($this->user);
    }

    protected function url(string $action, $id = null): string
    {
        return '/api/' . $this->prefix() . '/' . $action . ($id !== null ? '/' . $id : '');
    }

    protected function table(): string
    {
        $modelClass = $this->model();

        return (new $modelClass())->getTable();
    }

    /** Ids devolvidos pelo json (lista simples ou paginada). */
    protected function listedIds(TestResponse $response): array
    {
        $records = $response->json('mensagem.data') ?? $response->json('mensagem') ?? [];

        return array_map(fn ($record) => (int) ($record['id'] ?? $record['value'] ?? 0), $records);
    }

    public function testJsonListsTheActiveRecords(): void
    {
        $record = $this->createRecord();

        $response = $this->getJson($this->url('json'))->assertSuccessful();

        $this->assertContains((int) $record->getKey(), $this->listedIds($response));
    }

    public function testJsonFiltersById(): void
    {
        $record = $this->createRecord();
        $this->createRecord();

        $response = $this->getJson($this->url('json') . '?id=' . $record->getKey())->assertSuccessful();

        $this->assertSame([(int) $record->getKey()], $this->listedIds($response));
    }

    public function testJsonDoesNotListInactiveRecords(): void
    {
        $record = $this->createRecord();
        $this->getJson($this->url('destroy', $record->getKey()))->assertSuccessful();

        $response = $this->getJson($this->url('json'))->assertSuccessful();

        $this->assertNotContains((int) $record->getKey(), $this->listedIds($response));
    }

    public function testStoreCreatesTheRecord(): void
    {
        $response = $this->postJson($this->url('store'), $this->storePayload())->assertSuccessful();

        $this->assertNotEmpty($response->json('mensagem.id'));
        $this->assertDatabaseHas($this->table(), ['id' => $response->json('mensagem.id')] + $this->storedAttributes());
    }

    public function testStoreRejectsAnInvalidPayload(): void
    {
        $modelClass = $this->model();
        $before = $modelClass::count();

        $response = $this->postJson($this->url('store'), $this->invalidPayload())
            ->assertStatus($this->invalidStatus());

        $this->assertNotEmpty($response->json('mensagem') ?? $response->json('errors.error'));
        $this->assertSame($before, $modelClass::count());
    }

    public function testInfoReturnsTheRecord(): void
    {
        $record = $this->createRecord();

        $this->getJson($this->url('info', $record->getKey()))
            ->assertSuccessful()
            ->assertJsonPath('mensagem.id', $record->getKey());
    }

    public function testInfoOfAnUnknownRecordFails(): void
    {
        $this->getJson($this->url('info', 999999))->assertStatus($this->unknownRecordStatus());
    }

    public function testUpdateChangesTheRecord(): void
    {
        $record = $this->createRecord();

        $this->putJson($this->url('update', $record->getKey()), $this->updatePayload($record))->assertSuccessful();

        $this->assertDatabaseHas($this->table(), ['id' => $record->getKey()] + $this->updatedAttributes($record));
    }

    public function testUpdateRejectsAnInvalidPayload(): void
    {
        $record = $this->createRecord();

        $response = $this->putJson($this->url('update', $record->getKey()), $this->invalidPayload())
            ->assertStatus($this->invalidStatus());

        $this->assertNotEmpty($response->json('mensagem') ?? $response->json('errors.error'));
    }

    public function testDestroyDeactivatesTheRecord(): void
    {
        $record = $this->createRecord();

        $this->getJson($this->url('destroy', $record->getKey()))->assertSuccessful();

        $modelClass = $this->model();
        $query = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true) ? $modelClass::withTrashed() : $modelClass::query();
        $fresh = $query->find($record->getKey());

        $this->assertTrue($fresh === null || $fresh->active === 'no' || $fresh->trashed(), 'O registro continua ativo depois do destroy');
    }
}
