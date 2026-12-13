<?php

use App\Support\Coordenadas;

it('aceita os limites de latitude e longitude', function (float $latitude, float $longitude) {
    $coordenadas = new Coordenadas($latitude, $longitude);

    expect($coordenadas->latitude)->toBe($latitude)
        ->and($coordenadas->longitude)->toBe($longitude);
})->with([
    'mínimos' => [-90.0, -180.0],
    'máximos' => [90.0, 180.0],
    'Pedro Leopoldo' => [-19.6181, -44.0431],
]);

it('rejeita coordenadas fora do intervalo', function (float $latitude, float $longitude) {
    new Coordenadas($latitude, $longitude);
})->with([
    'latitude abaixo de -90' => [-90.1, 0.0],
    'latitude acima de 90' => [90.1, 0.0],
    'longitude abaixo de -180' => [0.0, -180.1],
    'longitude acima de 180' => [0.0, 180.1],
])->throws(InvalidArgumentException::class);
