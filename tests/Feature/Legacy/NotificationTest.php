<?php

namespace Tests\Feature\Legacy;

use App\Filial;
use App\Notification;
use App\Parametro;
use App\ParametroCampo;
use App\ParametroUser;
use App\Pessoa;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Laravel\Passport\Passport;

class NotificationTest extends LegacyCrudTestCase
{
    private Pessoa $pessoa;

    protected function setUp(): void
    {
        parent::setUp();

        $filial = factory(Filial::class)->create();
        $this->user = factory(User::class)->create(['filial_id' => $filial->id]);
        Passport::actingAs($this->user);

        $this->pessoa = factory(Pessoa::class)->create(['active' => 'yes', 'name' => 'Ana Cliente']);
        $this->configureChannel('email', ['domain' => 'clinica@example.com', 'transport' => 'smtp']);
        $this->configureChannel('whatsapp', ['whatsapp_number' => '5531999990000']);
    }

    private function configureChannel(string $key, array $fields): void
    {
        $parametro = (new Parametro())->forceFill([
            'name' => $key, 'key' => $key, 'type' => 'default', 'active' => 'yes',
            'user_id' => $this->user->id, 'tenant_id' => $this->user->tenant_id,
        ]);
        $parametro->save();

        foreach ($fields as $field => $value) {
            $campo = ParametroCampo::create([
                'name' => $field, 'key' => $field, 'parametro_id' => $parametro->id,
                'tenant_id' => $this->user->tenant_id, 'active' => 'yes', 'user_id' => $this->user->id,
            ]);
            ParametroUser::create([
                'p_value' => $value, 'p_campos_id' => $campo->id, 'tenant_id' => $this->user->tenant_id,
                'p_user_id' => $this->user->id, 'active' => 'yes', 'user_id' => $this->user->id,
            ]);
        }
    }

    protected function prefix(): string
    {
        return 'notification';
    }

    protected function model(): string
    {
        return Notification::class;
    }

    protected function storePayload(): array
    {
        return [
            'pessoa_id' => $this->pessoa->id,
            'type' => 'email',
            'title' => 'Lembrete',
            'message' => 'Sua sessão é amanhã às 10h.',
            'target_contact_address' => 'ana@example.com',
        ];
    }

    protected function storedAttributes(): array
    {
        return [
            'title' => 'Lembrete',
            'message' => 'Sua sessão é amanhã às 10h.',
            'origin_contact_address' => 'clinica@example.com',
            'target_contact_address' => 'ana@example.com',
            'target_contact_name' => 'Ana Cliente',
            'shipping_state' => 'waiting',
        ];
    }

    protected function updatePayload(Model $record): array
    {
        return ['title' => 'Lembrete atualizado', 'message' => 'Sua sessão foi remarcada.'] + $this->storePayload();
    }

    protected function updatedAttributes(Model $record): array
    {
        return ['title' => 'Lembrete atualizado', 'message' => 'Sua sessão foi remarcada.'];
    }

    public function testStoreUsesTheWhatsAppNumberAsOrigin(): void
    {
        $response = $this->postJson($this->url('store'), ['type' => 'whatsapp', 'target_contact_address' => '5531988887777'] + $this->storePayload())
            ->assertOk();

        $this->assertDatabaseHas('notifications', ['id' => $response->json('mensagem.id'), 'origin_contact_address' => '5531999990000']);
    }

    public function testStoreRejectsAnUnknownPerson(): void
    {
        $this->postJson($this->url('store'), ['pessoa_id' => 999999] + $this->storePayload())
            ->assertStatus(400)
            ->assertJsonPath('mensagem', fn ($message) => str_contains($message, __('messages.person_not_identified')));
    }

    public function testStoreRequiresTheChannelConfiguration(): void
    {
        Parametro::where('key', 'email')->update(['active' => 'no']);

        $this->postJson($this->url('store'), $this->storePayload())
            ->assertStatus(400)
            ->assertJsonPath('mensagem', fn ($message) => str_contains($message, __('notification.email_not_configured')));
    }

    public function testStoreRequiresTheUserBranch(): void
    {
        Passport::actingAs(factory(User::class)->create(['filial_id' => null]));

        $this->postJson($this->url('store'), $this->storePayload())
            ->assertStatus(400)
            ->assertJsonPath('mensagem', fn ($message) => str_contains($message, __('messages.branch_not_identified')));
    }

    public function testUpdateOfAnUnknownRecordFails(): void
    {
        $this->putJson($this->url('update', 999999), $this->storePayload())->assertStatus(400);
    }

    public function testDestroyOfAnUnknownRecordFails(): void
    {
        $this->getJson($this->url('destroy', 999999))->assertStatus(400);
    }
}
