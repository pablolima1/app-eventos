<?php

use App\Models\Denuncia;
use App\Models\Presenca;

it('grava o tipo do item denunciado com o nome curto do morph map', function () {
    $presenca = Presenca::factory()->create();

    $denuncia = Denuncia::factory()->for($presenca, 'denunciavel')->create();

    expect($denuncia->getRawOriginal('denunciavel_type'))->toBe('presenca')
        ->and($denuncia->denunciavel()->first()?->is($presenca))->toBeTrue();
});
