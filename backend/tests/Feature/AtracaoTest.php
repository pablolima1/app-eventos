<?php

use App\Enums\TipoAtracao;
use App\Models\Atracao;
use App\Models\Evento;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('acesso', function () {
    it('retorna 403 para usuários do app', function (string $method, string $uri) {
        $atracao = Atracao::factory()->create();

        $this->actingAs(User::factory()->create())
            ->{$method}(str_replace('{id}', (string) $atracao->id, $uri))
            ->assertForbidden();
    })->with([
        ['get', '/atracoes'],
        ['post', '/atracoes'],
        ['put', '/atracoes/{id}'],
        ['delete', '/atracoes/{id}'],
    ]);

    it('retorna 403 quando um moderador tenta excluir', function () {
        $atracao = Atracao::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->delete(route('atracoes.destroy', $atracao))
            ->assertForbidden();
    });
});

it('lista as atrações filtrando por tipo e busca', function () {
    Atracao::factory()->create(['nome' => 'DJ Lua', 'tipo' => TipoAtracao::Dj]);
    Atracao::factory()->create(['nome' => 'DJ Sol', 'tipo' => TipoAtracao::Dj]);
    Atracao::factory()->create(['nome' => 'Banda Lua Cheia', 'tipo' => TipoAtracao::Banda]);

    $this->actingAs(User::factory()->moderador()->create())
        ->get(route('atracoes.index', ['tipo' => 'dj', 'busca' => 'lua']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('atracoes/index')
            ->has('atracoes.data', 1)
            ->where('atracoes.data.0.nome', 'DJ Lua')
            ->has('tipoOptions', 4)
        );
});

it('cadastra a atração com slug e Instagram normalizado', function () {
    $this->actingAs(User::factory()->moderador()->create())
        ->post(route('atracoes.store'), ['nome' => 'DJ Lua', 'tipo' => 'dj', 'instagram' => '@DJ.Lua'])
        ->assertRedirect(route('atracoes.index'));

    expect(Atracao::query()->sole())
        ->slug->toBe('dj-lua')
        ->instagram->toBe('dj.lua')
        ->tipo->toBe(TipoAtracao::Dj);
});

it('rejeita atração sem nome ou com tipo inválido', function (array $dados, string $campo) {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('atracoes.store'), $dados)
        ->assertSessionHasErrors($campo);
})->with([
    'sem nome' => [['nome' => '', 'tipo' => 'dj'], 'nome'],
    'tipo inválido' => [['nome' => 'DJ Lua', 'tipo' => 'orquestra'], 'tipo'],
]);

it('abre o formulário com os dados da atração', function () {
    $atracao = Atracao::factory()->create(['nome' => 'DJ Lua']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('atracoes.edit', $atracao))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('atracoes/edit')
            ->where('atracao.nome', 'DJ Lua')
        );
});

it('atualiza a atração mantendo o slug', function () {
    $atracao = Atracao::factory()->create(['nome' => 'DJ Lua', 'slug' => 'dj-lua']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('atracoes.update', $atracao), ['nome' => 'DJ Lua Nova', 'tipo' => 'dj'])
        ->assertRedirect(route('atracoes.index'));

    expect($atracao->fresh())
        ->nome->toBe('DJ Lua Nova')
        ->slug->toBe('dj-lua');
});

it('exclui a atração e ela some dos eventos', function () {
    $atracao = Atracao::factory()->create();
    $evento = Evento::factory()->create();
    $evento->atracoes()->attach($atracao, ['ordem' => 0]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('atracoes.destroy', $atracao))
        ->assertSessionHasNoErrors();

    $this->assertSoftDeleted($atracao);
    expect($evento->atracoes()->count())->toBe(0);
});
