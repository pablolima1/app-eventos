<?php

use App\Enums\PapelUsuario;
use App\Enums\StatusUsuario;
use App\Enums\Visibilidade;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Str;

it('gera um public_id ULID e mantém o id inteiro como chave', function () {
    $user = User::factory()->create();

    expect(Str::isUlid($user->public_id))->toBeTrue()
        ->and($user->getKey())->toBeInt()
        ->and(User::query()->where('public_id', $user->public_id)->value('id'))->toBe($user->id);
});

it('não expõe telefone nem data de nascimento ao serializar', function () {
    $user = User::factory()->create(['telefone' => '5531999998888']);

    expect($user->toArray())->not->toHaveKeys(['telefone', 'data_nascimento', 'password']);
});

it('cria usuários com presença anônima, papel de usuário e status ativo', function () {
    $user = User::query()->create(['name' => 'Ana', 'email' => 'ana@exemplo.com.br']);

    expect($user->visibilidade_padrao)->toBe(Visibilidade::Anonima)
        ->and($user->papel)->toBe(PapelUsuario::Usuario)
        ->and($user->status)->toBe(StatusUsuario::Ativo);
});

it('rejeita papel e status na atribuição em massa', function (string $campo, string $valor) {
    new User(['name' => 'Ana', $campo => $valor]);
})->with([
    'papel' => ['papel', 'admin'],
    'status' => ['status', 'banido'],
])->throws(MassAssignmentException::class);

it('separa quem o usuário segue de quem segue o usuário', function () {
    [$ana, $bruno] = User::factory()->count(2)->create();

    $ana->seguindo()->attach($bruno);

    expect($ana->seguindo()->pluck('users.id')->all())->toBe([$bruno->id])
        ->and($ana->seguidores()->count())->toBe(0)
        ->and($bruno->seguidores()->pluck('users.id')->all())->toBe([$ana->id]);
});
