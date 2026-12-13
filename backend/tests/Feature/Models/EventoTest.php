<?php

use App\Models\Atracao;
use App\Models\Evento;

it('lista as atrações na ordem de apresentação', function () {
    $evento = Evento::factory()->create();
    [$headliner, $abertura] = Atracao::factory()->count(2)->create();
    $evento->atracoes()->attach($headliner, ['ordem' => 2]);
    $evento->atracoes()->attach($abertura, ['ordem' => 1]);

    expect($evento->atracoes()->pluck('atracoes.id')->all())->toBe([$abertura->id, $headliner->id]);
});
