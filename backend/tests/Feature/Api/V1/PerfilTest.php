<?php

use App\Models\Cidade;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

/**
 * Usuário logado como vem do banco numa requisição real (com todas as colunas).
 */
function logado(User $user): User
{
    $user = $user->fresh() ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

it('completa o perfil de quem acabou de entrar', function () {
    $cidade = Cidade::factory()->create(['slug' => 'pedro-leopoldo']);
    $user = logado(User::factory()->semPerfil()->create(['name' => '']));

    $this->patchJson(route('api.v1.eu.update'), [
        'nome' => 'Ana Souza',
        'data_nascimento' => '2000-05-20',
        'genero' => 'mulher',
        'instagram' => 'https://instagram.com/Ana.Souza/',
        'cidade' => 'pedro-leopoldo',
        'visibilidade_padrao' => 'quem_sigo',
    ])
        ->assertOk()
        ->assertJsonPath('perfil_completo', true)
        ->assertJsonPath('instagram', 'ana.souza')
        ->assertJsonPath('cidade', 'pedro-leopoldo');

    expect($user->refresh()->cidade_id)->toBe($cidade->id);
});

it('altera só os campos enviados', function () {
    $user = logado(User::factory()->create(['name' => 'Ana', 'bio' => 'Bio antiga']));

    $this->patchJson(route('api.v1.eu.update'), ['bio' => null])->assertOk();

    expect($user->refresh())->name->toBe('Ana')->bio->toBeNull();
});

it('recusa menores de 18 anos', function () {
    logado(User::factory()->semPerfil()->create());

    $this->patchJson(route('api.v1.eu.update'), ['data_nascimento' => '2009-01-14'])
        ->assertJsonValidationErrors(['data_nascimento' => 'O app é para maiores de 18 anos.']);

    $this->patchJson(route('api.v1.eu.update'), ['data_nascimento' => '2009-01-13'])->assertOk();
});

it('não deixa trocar a data de nascimento depois de informada', function () {
    $user = logado(User::factory()->create(['data_nascimento' => '2000-05-20']));

    $this->patchJson(route('api.v1.eu.update'), ['data_nascimento' => '1990-01-01'])
        ->assertJsonValidationErrors(['data_nascimento' => 'não pode ser alterada']);

    $this->patchJson(route('api.v1.eu.update'), ['data_nascimento' => '2000-05-20'])->assertOk();
});

it('não deixa o usuário mudar o próprio papel ou status', function () {
    $user = logado(User::factory()->create());

    $this->patchJson(route('api.v1.eu.update'), ['papel' => 'admin', 'status' => 'ativo', 'nome' => 'Ana'])->assertOk();

    expect($user->refresh()->papel->value)->toBe('usuario');
});

it('valida os campos do perfil', function (array $dados, string $campo) {
    logado(User::factory()->create());

    $this->patchJson(route('api.v1.eu.update'), $dados)->assertJsonValidationErrors($campo);
})->with([
    'nome vazio' => [['nome' => ''], 'nome'],
    'gênero desconhecido' => [['genero' => 'outro'], 'genero'],
    'cidade inativa' => [['cidade' => 'nao-existe'], 'cidade'],
    'visibilidade desconhecida' => [['visibilidade_padrao' => 'amigos'], 'visibilidade_padrao'],
    'bio longa' => [['bio' => str_repeat('a', 161)], 'bio'],
]);
