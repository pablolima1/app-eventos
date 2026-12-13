<?php

use App\Enums\PeriodoAgenda;
use App\Support\JanelaAgenda;
use Carbon\CarbonImmutable;

function janela(PeriodoAgenda $periodo, string $agora): JanelaAgenda
{
    return JanelaAgenda::para($periodo, CarbonImmutable::parse($agora), horaVirada: 5);
}

it('vai de agora até as 5h do dia seguinte em "hoje"', function () {
    $janela = janela(PeriodoAgenda::Hoje, '2027-01-13 15:00'); // quarta

    expect($janela->inicio->toDateTimeString())->toBe('2027-01-13 15:00:00')
        ->and($janela->fim?->toDateTimeString())->toBe('2027-01-14 05:00:00');
});

it('considera a madrugada como parte da noite anterior em "hoje"', function () {
    $janela = janela(PeriodoAgenda::Hoje, '2027-01-14 02:00');

    expect($janela->fim?->toDateTimeString())->toBe('2027-01-14 05:00:00');
});

it('vai de sexta às 18h até segunda às 5h no fim de semana', function () {
    $janela = janela(PeriodoAgenda::FimDeSemana, '2027-01-13 15:00'); // quarta

    expect($janela->inicio->toDateTimeString())->toBe('2027-01-15 18:00:00')
        ->and($janela->fim?->toDateTimeString())->toBe('2027-01-18 05:00:00');
});

it('começa agora quando o fim de semana já está em andamento', function (string $agora) {
    $janela = janela(PeriodoAgenda::FimDeSemana, $agora);

    expect($janela->inicio->toDateTimeString())->toBe(CarbonImmutable::parse($agora)->toDateTimeString())
        ->and($janela->fim?->toDateTimeString())->toBe('2027-01-18 05:00:00');
})->with([
    'sábado à tarde' => ['2027-01-16 15:00'],
    'madrugada de segunda' => ['2027-01-18 02:00'],
]);

it('não tem fim em "próximos"', function () {
    expect(janela(PeriodoAgenda::Proximos, '2027-01-13 15:00')->fim)->toBeNull();
});
