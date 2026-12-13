<?php

use App\Support\Slug;

it('gera o slug a partir do texto quando está livre', function () {
    expect(Slug::unico('Bar do Zé', fn (string $slug): bool => false))->toBe('bar-do-ze');
});

it('acrescenta um sufixo numérico enquanto o slug já existir', function () {
    $existentes = ['bar-do-ze', 'bar-do-ze-2'];

    expect(Slug::unico('Bar do Zé', fn (string $slug): bool => in_array($slug, $existentes, true)))
        ->toBe('bar-do-ze-3');
});
