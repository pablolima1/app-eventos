<?php

use App\Support\Instagram;

it('extrai o usuário do que foi colado', function (?string $colado, ?string $esperado) {
    expect(Instagram::normalizar($colado))->toBe($esperado);
})->with([
    'com @' => ['@Bar_Do_Ze', 'bar_do_ze'],
    'só o usuário' => ['bar.do.ze', 'bar.do.ze'],
    'link do perfil' => ['https://www.instagram.com/Bar_Do_Ze/?hl=pt-br', 'bar_do_ze'],
    'link sem https' => ['instagram.com/bardoze', 'bardoze'],
    'vazio' => ['  ', null],
    'nulo' => [null, null],
]);
