<?php

use App\Models\LocalExcecao;
use App\Models\LocalHorario;
use App\Support\Funcionamento;
use Carbon\CarbonImmutable;
use Tests\TestCase;

// As exceções usam o cast de data do Eloquent, que precisa da aplicação.
uses(TestCase::class);

/**
 * 18/12/2026 é uma sexta-feira (dia_semana 5).
 *
 * @param  list<array{int, string, string}>  $horarios  [dia_semana, abre, fecha]
 */
function situacao(array $horarios, string $agora): ?Funcionamento
{
    $modelos = array_map(
        fn (array $h): LocalHorario => new LocalHorario(['dia_semana' => $h[0], 'abre' => $h[1], 'fecha' => $h[2]]),
        $horarios,
    );

    return Funcionamento::agora($modelos, CarbonImmutable::parse($agora, 'America/Sao_Paulo'), 5);
}

it('está aberto dentro do horário do dia', function () {
    $situacao = situacao([[5, '18:00', '23:00']], '2026-12-18 20:00');

    expect($situacao?->aberto)->toBeTrue()
        ->and($situacao?->fecha->format('Y-m-d H:i'))->toBe('2026-12-18 23:00');
});

it('continua aberto depois da meia-noite no horário que passa da meia-noite', function () {
    // Sábado, 1h: ainda é a noite de sexta (18h às 2h).
    $situacao = situacao([[5, '18:00', '02:00']], '2026-12-19 01:00');

    expect($situacao?->aberto)->toBeTrue()
        ->and($situacao?->fecha->format('Y-m-d H:i'))->toBe('2026-12-19 02:00');
});

it('avisa quando abre mais tarde na mesma noite', function () {
    $situacao = situacao([[5, '18:00', '02:00']], '2026-12-18 15:00');

    expect($situacao?->aberto)->toBeFalse()
        ->and($situacao?->abre->format('Y-m-d H:i'))->toBe('2026-12-18 18:00');
});

it('não aparece depois de fechar nem em dia sem horário', function (string $agora) {
    expect(situacao([[5, '18:00', '02:00']], $agora))->toBeNull();
})->with([
    'sábado 3h, já fechou' => '2026-12-19 03:00',
    'quinta à noite' => '2026-12-17 21:00',
]);

it('com almoço e jantar, mostra o próximo intervalo', function () {
    $horarios = [[5, '11:00', '15:00'], [5, '19:00', '23:00']];

    expect(situacao($horarios, '2026-12-18 12:00')?->fecha->format('H:i'))->toBe('15:00')
        ->and(situacao($horarios, '2026-12-18 16:00')?->aberto)->toBeFalse()
        ->and(situacao($horarios, '2026-12-18 16:00')?->abre->format('H:i'))->toBe('19:00');
});

it('junta intervalos que se encostam', function () {
    $situacao = situacao([[5, '11:00', '15:00'], [5, '15:00', '23:00']], '2026-12-18 14:00');

    expect($situacao?->fecha->format('H:i'))->toBe('23:00');
});

it('junta a noite de sexta com a madrugada cadastrada no sábado', function () {
    // Sexta 20h às 0h + sábado 0h às 4h = aberto até 4h.
    $situacao = situacao([[5, '20:00', '00:00'], [6, '00:00', '04:00']], '2026-12-18 23:00');

    expect($situacao?->aberto)->toBeTrue()
        ->and($situacao?->fecha->format('Y-m-d H:i'))->toBe('2026-12-19 04:00');
});

it('aberto 24 horas quando abre e fecha no mesmo horário', function () {
    $situacao = situacao([[5, '00:00', '00:00']], '2026-12-18 10:00');

    expect($situacao?->aberto)->toBeTrue()
        ->and($situacao?->fecha->format('Y-m-d H:i'))->toBe('2026-12-19 00:00');
});

it('lista os intervalos de um período, incluindo o que já está acontecendo', function () {
    $horarios = [new LocalHorario(['dia_semana' => 5, 'abre' => '18:00', 'fecha' => '02:00'])];
    $de = CarbonImmutable::parse('2027-01-16 01:00', 'America/Sao_Paulo'); // sábado, 1h

    $intervalos = Funcionamento::intervalosEntre($horarios, $de, $de->addDays(8));

    expect(array_map(fn (array $i): string => $i[0]->format('d H:i').' → '.$i[1]->format('d H:i'), $intervalos))
        ->toBe(['15 18:00 → 16 02:00', '22 18:00 → 23 02:00']);
});

describe('exceções', function () {
    $sexta = [new LocalHorario(['dia_semana' => 5, 'abre' => '18:00', 'fecha' => '02:00'])];

    it('fechado no dia tira o horário da semana', function () use ($sexta) {
        $excecoes = [new LocalExcecao(['data' => '2026-12-18', 'abre' => null, 'fecha' => null])];

        expect(Funcionamento::agora($sexta, CarbonImmutable::parse('2026-12-18 20:00'), 5, $excecoes))->toBeNull();
    });

    it('horário especial vale no lugar do horário da semana, inclusive em dia sem horário', function () use ($sexta) {
        $excecoes = [
            new LocalExcecao(['data' => '2026-12-18', 'abre' => '12:00', 'fecha' => '17:00']),
            new LocalExcecao(['data' => '2026-12-21', 'abre' => '10:00', 'fecha' => '14:00']), // segunda
        ];

        $intervalos = Funcionamento::intervalosEntre(
            $sexta,
            CarbonImmutable::parse('2026-12-18 08:00'),
            CarbonImmutable::parse('2026-12-26 00:00'),
            $excecoes,
        );

        expect(array_map(fn (array $i): string => $i[0]->format('d H:i').'-'.$i[1]->format('d H:i'), $intervalos))
            ->toBe(['18 12:00-18 17:00', '21 10:00-21 14:00', '25 18:00-26 02:00']);
    });
});
