<?php

use App\Models\Categoria;
use App\Models\Cidade;
use App\Models\DocumentoLegal;
use App\Models\Evento;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('cria as cidades piloto e as categorias sem duplicar ao rodar de novo', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Cidade::query()->pluck('slug')->sort()->values()->all())
        ->toBe(['confins', 'lagoa-santa', 'matozinhos', 'pedro-leopoldo'])
        ->and(Categoria::query()->count())->toBe(12);
});

it('não cria usuários nem eventos fictícios fora do ambiente local', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Evento::query()->count())->toBe(0);
});

it('publica a versão 1.0 dos termos e da política de privacidade sem duplicar', function () {
    config(['eventos.legal.contato' => 'privacidade@exemplo.com.br']);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $documentos = DocumentoLegal::query()->get();

    expect($documentos)->toHaveCount(2)
        ->and($documentos->pluck('versao')->unique()->all())->toBe(['1.0'])
        ->and($documentos->every(fn (DocumentoLegal $documento): bool => ! str_contains($documento->conteudo, '{{')))->toBeTrue()
        ->and($documentos->every(fn (DocumentoLegal $documento): bool => str_contains($documento->conteudo, 'privacidade@exemplo.com.br')))->toBeTrue();
});
