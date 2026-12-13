<?php

use App\Support\HistoricoPresencas;
use App\Support\Termometro;

function termometroPadrao(): Termometro
{
    return new Termometro(
        pesos: ['presencas' => 50, 'visualizacoes' => 25, 'historico' => 25],
        pesoTalvez: 0.5,
        referenciaPresencas: 15,
        referenciaVisualizacoes: 80,
        pesoReferencia: 3,
        minimoPresencas: 3,
        minimoVisualizacoes: 20,
    );
}

it('fica vazio enquanto o evento não tem presenças nem visualizações suficientes', function () {
    expect(termometroPadrao()->calcular(2, 0, 19, new HistoricoPresencas, new HistoricoPresencas))->toBeNull();
});

it('aparece com o mínimo de presenças ou de visualizações', function () {
    expect(termometroPadrao()->calcular(3, 0, 0, new HistoricoPresencas, new HistoricoPresencas))->not->toBeNull()
        ->and(termometroPadrao()->calcular(0, 0, 20, new HistoricoPresencas, new HistoricoPresencas))->not->toBeNull();
});

it('dá 50 para um evento na média, num local sem histórico', function () {
    expect(termometroPadrao()->calcular(15, 0, 80, new HistoricoPresencas, new HistoricoPresencas))->toBe(50);
});

it('chega a 100 no máximo', function () {
    $cidade = new HistoricoPresencas(eventos: 10, presencas: 10, visualizacoes: 100);

    expect(termometroPadrao()->calcular(500, 0, 5000, new HistoricoPresencas(eventos: 50, presencas: 5000, visualizacoes: 1000), $cidade))->toBe(100);
});

it('conta o "talvez" como metade de um "vou"', function () {
    $local = new HistoricoPresencas(eventos: 5, presencas: 50, visualizacoes: 300);
    $cidade = new HistoricoPresencas(eventos: 20, presencas: 300, visualizacoes: 1500);

    expect(termometroPadrao()->calcular(8, 4, 40, $local, $cidade))
        ->toBe(termometroPadrao()->calcular(10, 0, 40, $local, $cidade));
});

it('compara com a média do próprio local: o mesmo público esquenta mais um bar pequeno', function () {
    $cidade = new HistoricoPresencas(eventos: 30, presencas: 600, visualizacoes: 3000);
    $barPequeno = new HistoricoPresencas(eventos: 10, presencas: 50, visualizacoes: 200);
    $casaGrande = new HistoricoPresencas(eventos: 10, presencas: 600, visualizacoes: 3000);

    expect(termometroPadrao()->calcular(12, 0, 50, $barPequeno, $cidade))
        ->toBeGreaterThan(termometroPadrao()->calcular(12, 0, 50, $casaGrande, $cidade) ?? 100);
});

it('suaviza a média de quem tem pouco histórico com a referência', function () {
    // Um único evento passado com 1 pessoa não deixa um evento com 6 confirmados "lotado".
    $local = new HistoricoPresencas(eventos: 1, presencas: 1, visualizacoes: 10);

    expect(termometroPadrao()->calcular(6, 0, 30, $local, new HistoricoPresencas))->toBeLessThan(67);
});
