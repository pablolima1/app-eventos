<?php

use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\User;
use App\Support\Coordenadas;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function dadosLocal(Cidade $cidade, array $overrides = []): array
{
    return [
        'cidade_id' => $cidade->id,
        'nome' => 'Bar do Zé',
        'descricao' => 'Música ao vivo toda sexta.',
        'cep' => '33600-000',
        'logradouro' => 'Rua Principal',
        'numero' => '100',
        'bairro' => 'Centro',
        'latitude' => -19.6181,
        'longitude' => -44.0431,
        'instagram' => 'https://www.instagram.com/Bar_Do_Ze/',
        'telefone' => '(31) 99999-8888',
        'parceiro' => true,
        'verificado' => false,
        ...$overrides,
    ];
}

describe('acesso', function () {
    it('redireciona visitantes para o login', function (string $method, string $uri) {
        $local = Local::factory()->create();

        $this->{$method}(str_replace('{id}', (string) $local->id, $uri))
            ->assertRedirect(route('login'));
    })->with([
        ['get', '/locais'],
        ['get', '/locais/create'],
        ['post', '/locais'],
        ['get', '/locais/{id}/edit'],
        ['put', '/locais/{id}'],
        ['delete', '/locais/{id}'],
    ]);

    it('retorna 403 para usuários do app', function (string $method, string $uri) {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->create())
            ->{$method}(str_replace('{id}', (string) $local->id, $uri))
            ->assertForbidden();
    })->with([
        ['get', '/locais'],
        ['post', '/locais'],
        ['put', '/locais/{id}'],
        ['delete', '/locais/{id}'],
    ]);

    it('retorna 403 quando um moderador tenta excluir', function () {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->delete(route('locais.destroy', $local))
            ->assertForbidden();

        expect($local->fresh()?->trashed())->toBeFalse();
    });
});

describe('listagem', function () {
    it('lista os locais paginados, com cidade e total de eventos', function () {
        $local = Local::factory()->create(['nome' => 'Aaa Bar']);
        Evento::factory()->count(2)->for($local)->create();
        Local::factory()->count(16)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('locais.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('locais/index')
                ->has('locais.data', 15)
                ->where('locais.meta.total', 17)
                ->where('locais.data.0.nome', 'Aaa Bar')
                ->where('locais.data.0.cidade_nome', $local->cidade->nome)
                ->where('locais.data.0.eventos_count', 2)
            );
    });

    it('filtra por cidade e busca por nome', function () {
        $cidade = Cidade::factory()->create();
        Local::factory()->for($cidade)->create(['nome' => 'Bar do Zé', 'bairro' => 'Centro']);
        Local::factory()->for($cidade)->create(['nome' => 'Arena Central', 'bairro' => 'Centro', 'instagram' => 'arena']);
        Local::factory()->create(['nome' => 'Bar da Praça', 'bairro' => 'Centro']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('locais.index', ['cidade_id' => $cidade->id, 'busca' => 'bar']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('locais.data', 1)
                ->where('locais.data.0.nome', 'Bar do Zé')
            );
    });
});

describe('cadastro', function () {
    it('cadastra o local com slug, Instagram e telefone normalizados', function () {
        $cidade = Cidade::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('locais.store'), dadosLocal($cidade))
            ->assertRedirect(route('locais.index'));

        $local = Local::query()->sole();
        expect($local->slug)->toBe('bar-do-ze')
            ->and($local->instagram)->toBe('bar_do_ze')
            ->and($local->telefone)->toBe('31999998888')
            ->and($local->cep)->toBe('33600000')
            ->and($local->localizacao)->toEqual(new Coordenadas(-19.6181, -44.0431))
            ->and($local->parceiro)->toBeTrue();
    });

    it('gera um slug diferente para outro local com o mesmo nome na mesma cidade', function () {
        $cidade = Cidade::factory()->create();
        Local::factory()->for($cidade)->create(['slug' => 'bar-do-ze']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('locais.store'), dadosLocal($cidade));

        expect(Local::query()->latest('id')->value('slug'))->toBe('bar-do-ze-2');
    });

    it('rejeita dados inválidos', function (array $overrides, string $campo) {
        $cidade = Cidade::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('locais.store'), dadosLocal($cidade, $overrides))
            ->assertSessionHasErrors($campo);

        expect(Local::query()->count())->toBe(0);
    })->with([
        'sem nome' => [['nome' => ''], 'nome'],
        'cidade inexistente' => [['cidade_id' => 999999], 'cidade_id'],
        'sem coordenadas' => [['latitude' => null], 'latitude'],
        'latitude fora do intervalo' => [['latitude' => -91], 'latitude'],
        'Instagram com caracteres inválidos' => [['instagram' => 'bar do zé'], 'instagram'],
        'telefone incompleto' => [['telefone' => '3199'], 'telefone'],
    ]);
});

describe('edição', function () {
    it('abre o formulário com os dados do local', function () {
        $local = Local::factory()->create(['localizacao' => new Coordenadas(-19.6181, -44.0431)]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('locais.edit', $local))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('locais/edit')
                ->where('local.latitude', -19.6181)
                ->where('local.longitude', -44.0431)
                ->where('local.cidade_nome', $local->cidade->nome)
            );
    });

    it('atualiza o local mantendo o slug', function () {
        $local = Local::factory()->create(['nome' => 'Bar Antigo', 'slug' => 'bar-antigo']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('locais.update', $local), dadosLocal($local->cidade, ['nome' => 'Bar Novo']))
            ->assertRedirect(route('locais.index'));

        expect($local->fresh())
            ->nome->toBe('Bar Novo')
            ->slug->toBe('bar-antigo');
    });

    it('gera outro slug ao mudar para uma cidade que já usa o mesmo slug', function () {
        $destino = Cidade::factory()->create();
        Local::factory()->for($destino)->create(['slug' => 'bar-do-ze']);
        $local = Local::factory()->create(['slug' => 'bar-do-ze']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('locais.update', $local), dadosLocal($destino));

        expect($local->fresh()?->slug)->toBe('bar-do-ze-2');
    });
});

describe('exclusão', function () {
    it('exclui (soft delete) um local sem eventos por acontecer', function () {
        $local = Local::factory()->create();
        Evento::factory()->passado()->for($local)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('locais.destroy', $local))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($local);
    });

    it('impede excluir um local com evento publicado por acontecer', function () {
        $local = Local::factory()->create();
        Evento::factory()->for($local)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('locais.destroy', $local))
            ->assertSessionHasErrors('local');

        expect($local->fresh()?->trashed())->toBeFalse();
    });
});
