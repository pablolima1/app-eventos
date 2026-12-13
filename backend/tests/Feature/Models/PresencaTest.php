<?php

use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

it('não expõe a idade ao serializar', function () {
    $presenca = Presenca::factory()->create();

    expect($presenca->toArray())->not->toHaveKey('idade');
});

it('rejeita uma segunda presença do mesmo usuário no mesmo evento', function () {
    $evento = Evento::factory()->create();
    $user = User::factory()->create();
    Presenca::factory()->for($evento)->for($user)->create();

    Presenca::factory()->for($evento)->for($user)->create();
})->throws(UniqueConstraintViolationException::class);
