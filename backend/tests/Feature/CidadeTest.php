<?php

use App\Enums\Uf;
use App\Models\Cidade;
use App\Models\Local;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function cidadeValida(array $dados = []): array
{
    return [
        'nome' => 'Vespasiano',
        'uf' => 'MG',
        'latitude' => -19.6919,
        'longitude' => -43.9233,
        'raio_km' => 15,
        'ativa' => false,
        ...$dados,
    ];
}

describe('acesso', function () {
    it('retorna 403 para usuários do app', function () {
        $this->actingAs(User::factory()->create())->get(route('cidades.index'))->assertForbidden();
    });

    it('deixa o moderador ver, mas não cadastrar, editar ou excluir', function () {
        $cidade = Cidade::factory()->create();
        $moderador = User::factory()->moderador()->create();

        $this->actingAs($moderador)->get(route('cidades.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('podeEditar', false));
        $this->actingAs($moderador)->post(route('cidades.store'), cidadeValida())->assertForbidden();
        $this->actingAs($moderador)->put(route('cidades.update', $cidade), cidadeValida())->assertForbidden();
        $this->actingAs($moderador)->delete(route('cidades.destroy', $cidade))->assertForbidden();
    });
});

it('lista as cidades, ativas primeiro, com locais e eventos por vir', function () {
    Cidade::factory()->create(['nome' => 'Betim', 'ativa' => false]);
    $ativa = Cidade::factory()->create(['nome' => 'Confins', 'ativa' => true]);
    Local::factory()->count(2)->create(['cidade_id' => $ativa->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('cidades.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('cidades/index')
            ->where('podeEditar', true)
            ->where('cidades.0.nome', 'Confins')
            ->where('cidades.0.locais_count', 2)
            ->where('cidades.1.nome', 'Betim'));
});

it('cadastra a cidade com slug e localização', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('cidades.store'), cidadeValida())
        ->assertRedirect(route('cidades.index'));

    $cidade = Cidade::query()->sole();

    expect($cidade)
        ->slug->toBe('vespasiano')
        ->uf->toBe(Uf::MG)
        ->ativa->toBeFalse()
        ->raio_km->toBe(15)
        ->and($cidade->localizacao->latitude)->toEqualWithDelta(-19.6919, 0.0001);
});

it('ativa a cidade sem mudar o slug', function () {
    $cidade = Cidade::factory()->create(['nome' => 'Vespasiano', 'slug' => 'vespasiano', 'ativa' => false]);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('cidades.update', $cidade), cidadeValida(['nome' => 'Vespasiano (MG)', 'ativa' => true]))
        ->assertRedirect(route('cidades.index'));

    expect($cidade->refresh())->ativa->toBeTrue()->slug->toBe('vespasiano')->nome->toBe('Vespasiano (MG)');
});

it('valida nome repetido na mesma UF e coordenadas fora do Brasil', function () {
    Cidade::factory()->create(['nome' => 'Vespasiano', 'uf' => Uf::MG]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('cidades.store'), cidadeValida(['latitude' => 48.85, 'longitude' => 2.35]))
        ->assertSessionHasErrors(['nome' => 'Já existe uma cidade com este nome nesta UF.', 'latitude', 'longitude']);
});

it('exclui cidade sem locais e recusa a que tem locais', function () {
    $admin = User::factory()->admin()->create();
    $vazia = Cidade::factory()->create();
    $comLocal = Cidade::factory()->create();
    Local::factory()->create(['cidade_id' => $comLocal->id]);

    $this->actingAs($admin)->delete(route('cidades.destroy', $vazia))->assertRedirect();
    $this->actingAs($admin)->delete(route('cidades.destroy', $comLocal))->assertSessionHasErrors('cidade');

    expect(Cidade::query()->pluck('id')->all())->toBe([$comLocal->id]);
});
