<?php

use App\Models\Cidade;
use App\Models\Local;
use App\Support\Coordenadas;
use Illuminate\Support\Facades\DB;

it('grava o ponto com latitude e longitude que o MySQL reconhece', function () {
    $local = Local::factory()->create(['localizacao' => new Coordenadas(-19.6181, -44.0431)]);

    $ponto = DB::selectOne(
        'select ST_Latitude(localizacao) as latitude, ST_Longitude(localizacao) as longitude from locais where id = ?',
        [$local->id],
    );

    expect((float) $ponto->latitude)->toBe(-19.6181)
        ->and((float) $ponto->longitude)->toBe(-44.0431);
});

it('lê de volta as mesmas coordenadas gravadas', function () {
    $cidade = Cidade::factory()->create(['localizacao' => new Coordenadas(-19.6272, -43.8933)]);

    $lida = Cidade::query()->findOrFail($cidade->id)->localizacao;

    expect($lida->latitude)->toBe(-19.6272)
        ->and($lida->longitude)->toBe(-43.8933);
});

it('lê pontos criados pelo próprio MySQL', function () {
    $local = Local::factory()->create();
    DB::update(
        "update locais set localizacao = ST_GeomFromText('POINT(-19.5575 -44.0814)', 4326) where id = ?",
        [$local->id],
    );

    $lida = Local::query()->findOrFail($local->id)->localizacao;

    expect($lida->latitude)->toBe(-19.5575)
        ->and($lida->longitude)->toBe(-44.0814);
});

it('rejeita valores que não são Coordenadas', function () {
    Local::factory()->make(['localizacao' => [-19.6181, -44.0431]]);
})->throws(InvalidArgumentException::class);
