<?php

use App\Support\PerfilPublico;

function perfil(): PerfilPublico
{
    return new PerfilPublico(minimoPresencas: 10, minimoPorGrupo: 3, arredondamento: 5, faixasEtarias: [18, 25, 35, 45]);
}

it('não mostra o perfil abaixo do mínimo de presenças', function () {
    $resultado = perfil()->calcular(['mulher' => 5, 'homem' => 4], [20 => 9]);

    expect($resultado)->toBe([
        'disponivel' => false, 'total' => 9, 'minimo' => 10, 'generos' => [], 'faixas' => [],
    ]);
});

it('calcula percentuais arredondados de 5 em 5 por gênero e faixa etária', function () {
    $resultado = perfil()->calcular(
        ['mulher' => 7, 'homem' => 5],
        [19 => 4, 22 => 2, 27 => 6],
    );

    expect($resultado['disponivel'])->toBeTrue()
        ->and($resultado['total'])->toBe(12)
        ->and($resultado['generos'])->toBe([
            ['chave' => 'mulher', 'label' => 'Mulher', 'percentual' => 60],
            ['chave' => 'homem', 'label' => 'Homem', 'percentual' => 40],
        ])
        ->and($resultado['faixas'])->toBe([
            ['chave' => '18_24', 'label' => '18–24', 'percentual' => 50],
            ['chave' => '25_34', 'label' => '25–34', 'percentual' => 50],
        ]);
});

it('soma grupos com menos de 3 pessoas em "outros"', function () {
    $resultado = perfil()->calcular(
        ['mulher' => 6, 'homem' => 6, 'nao_binario' => 2],
        [20 => 6, 30 => 6, 50 => 2],
    );

    expect(array_column($resultado['generos'], 'chave'))->toBe(['mulher', 'homem', 'outros'])
        ->and(array_column($resultado['faixas'], 'chave'))->toBe(['18_24', '25_34', 'outros'])
        ->and(array_column($resultado['faixas'], 'percentual'))->toBe([45, 45, 15]);
});

it('conta "prefiro não dizer" no total, mas não no gráfico de gênero', function () {
    $resultado = perfil()->calcular(['mulher' => 5, 'homem' => 5, 'prefiro_nao_dizer' => 10], [20 => 20]);

    expect($resultado['total'])->toBe(20)
        ->and($resultado['generos'])->toBe([
            ['chave' => 'mulher', 'label' => 'Mulher', 'percentual' => 50],
            ['chave' => 'homem', 'label' => 'Homem', 'percentual' => 50],
        ]);
});
