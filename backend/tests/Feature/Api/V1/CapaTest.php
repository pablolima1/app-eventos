<?php

use App\Models\Evento;
use App\Models\Local;
use App\Support\Imagem;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

it('entrega a maior versão da capa do evento, com CORS para o app', function () {
    Storage::disk('public')->put('eventos/xyz/1080.webp', 'capa-grande');
    Storage::disk('public')->put('eventos/xyz/480.webp', 'capa-pequena');
    $evento = Evento::factory()->create(['capa' => new Imagem('eventos/xyz', '#aa0000', 1080, 1350, [480, 1080])]);

    $resposta = $this->get(route('api.v1.eventos.capa', $evento->slug), ['Origin' => 'http://localhost:5176'])
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5176');

    expect($resposta->streamedContent())->toBe('capa-grande');
});

it('usa a foto do local quando o evento não tem capa', function () {
    Storage::disk('public')->put('locais/abc/1600.webp', 'foto-do-local');
    $local = Local::factory()->create(['capa' => new Imagem('locais/abc', '#336699', 1600, 900, [480, 1600])]);
    $evento = Evento::factory()->for($local)->create(['cidade_id' => $local->cidade_id, 'capa' => null]);

    expect($this->get(route('api.v1.eventos.capa', $evento->slug))->assertOk()->streamedContent())->toBe('foto-do-local');
});

it('retorna 404 sem capa nem foto do local, e para rascunho', function () {
    $local = Local::factory()->create(['capa' => null]);
    $semCapa = Evento::factory()->for($local)->create(['cidade_id' => $local->cidade_id, 'capa' => null]);
    $rascunho = Evento::factory()->rascunho()->create();

    $this->get(route('api.v1.eventos.capa', $semCapa->slug))->assertNotFound();
    $this->get(route('api.v1.eventos.capa', $rascunho->slug))->assertNotFound();
});
