<?php

use App\Models\Categoria;
use App\Models\Cidade;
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
