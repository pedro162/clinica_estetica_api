<?php

namespace Tests\Feature;

use Illuminate\Http\JsonResponse;
use Tests\TestCase;

/**
 * As mensagens da API saem em pt_BR por padrão e em inglês quando o cliente envia Accept-Language: en.
 */
class LocaleTest extends TestCase
{
    public function testMessagesUsePortugueseByDefault()
    {
        // O cliente de testes envia "Accept-Language: en-us" por padrão; vazio simula um cliente sem preferência.
        $this->postJson(route('receber.store'), [], ['Accept-Language' => ''])
            ->assertStatus(JsonResponse::HTTP_UNAUTHORIZED)
            ->assertJson(['error' => 'Não autenticado.']);
    }

    public function testMessagesFollowAcceptLanguageHeader()
    {
        $this->postJson(route('receber.store'), [], ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertStatus(JsonResponse::HTTP_UNAUTHORIZED)
            ->assertJson(['error' => 'Unauthenticated.']);
    }

    public function testUnsupportedLanguageKeepsDefault()
    {
        $this->postJson(route('receber.store'), [], ['Accept-Language' => 'fr-FR'])
            ->assertStatus(JsonResponse::HTTP_UNAUTHORIZED)
            ->assertJson(['error' => 'Não autenticado.']);
    }
}
