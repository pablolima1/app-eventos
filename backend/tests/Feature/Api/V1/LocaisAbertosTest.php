<?php

use App\Enums\StatusEvento;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\LocalHorario;
use App\Support\Coordenadas;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2027-01-15 20:00:00'); // sexta-feira, 20h

    $this->cidade = Cidade::factory()->create([
        'slug' => 'pedro-leopoldo',
        'localizacao' => new Coordenadas(-19.6181, -44.0431),
        'raio_km' => 25,
    ]);
});

/**
 * @param  list<array{int, string, string}>  $horarios  [dia_semana, abre, fecha]
 */
function localComHorario(Cidade $cidade, string $nome, array $horarios, ?Coordenadas $ponto = null): Local
{
    $local = Local::factory()->for($cidade)->create([
        'nome' => $nome,
        'localizacao' => $ponto ?? new Coordenadas(-19.6181, -44.0431),
    ]);

    foreach ($horarios as [$dia, $abre, $fecha]) {
        LocalHorario::factory()->for($local)->create(['dia_semana' => $dia, 'abre' => $abre, 'fecha' => $fecha]);
    }

    return $local;
}

it('lista quem está aberto agora e quem abre mais tarde, sem os fechados e os sem horário', function () {
    localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);
    localComHorario($this->cidade, 'Abre Tarde', [[5, '22:00', '04:00']]);
    localComHorario($this->cidade, 'Já Fechou', [[5, '11:00', '15:00']]);
    localComHorario($this->cidade, 'Só Sábado', [[6, '18:00', '23:00']]);
    Local::factory()->for($this->cidade)->create(['nome' => 'Casa de Show']);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.local.nome', 'Bar Aberto')
        ->assertJsonPath('0.aberto_agora', true)
        ->assertJsonPath('0.fecha_em', '2027-01-16T02:00:00-03:00')
        ->assertJsonPath('0.horarios', [['dia_semana' => 5, 'abre' => '18:00', 'fecha' => '02:00']])
        ->assertJsonPath('1.local.nome', 'Abre Tarde')
        ->assertJsonPath('1.aberto_agora', false)
        ->assertJsonPath('1.abre_em', '2027-01-15T22:00:00-03:00');
});

it('continua aberto de madrugada na noite que passa da meia-noite', function () {
    Carbon::setTestNow('2027-01-16 01:30:00'); // sábado, 1h30
    localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertJsonCount(1)
        ->assertJsonPath('0.aberto_agora', true);
});

it('mostra os da cidade antes das vizinhas e, em cada uma, os abertos primeiro', function () {
    $vizinha = Cidade::factory()->create(['localizacao' => new Coordenadas(-19.65, -44.05)]);
    localComHorario($vizinha, 'Aaa Vizinho', [[5, '18:00', '23:00']], new Coordenadas(-19.65, -44.05));
    localComHorario($this->cidade, 'Abre às 21h', [[5, '21:00', '23:00']]);
    localComHorario($this->cidade, 'Abre às 20h30', [[5, '20:30', '23:00']]);
    localComHorario($this->cidade, 'Zé Aberto', [[5, '18:00', '23:00']]);

    $nomes = collect($this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))->json())
        ->pluck('local.nome')
        ->all();

    expect($nomes)->toBe(['Zé Aberto', 'Abre às 20h30', 'Abre às 21h', 'Aaa Vizinho']);
});

it('traz o evento de hoje do local', function () {
    $local = localComHorario($this->cidade, 'Bar do Show', [[5, '18:00', '02:00']]);
    Evento::factory()->for($local)->create([
        'cidade_id' => $this->cidade->id,
        'titulo' => 'Samba na Sexta',
        'inicia_em' => '2027-01-15 21:00:00',
        'status' => StatusEvento::Publicado,
    ]);
    Evento::factory()->for($local)->create([
        'cidade_id' => $this->cidade->id,
        'inicia_em' => '2027-01-22 21:00:00',
        'status' => StatusEvento::Publicado,
    ]);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertJsonPath('0.evento_hoje.titulo', 'Samba na Sexta')
        ->assertJsonPath('0.evento_hoje.inicia_em', '2027-01-15T21:00:00-03:00');
});

it('perto de mim filtra pelo raio e informa a distância', function () {
    localComHorario($this->cidade, 'Perto', [[5, '18:00', '23:00']]);
    localComHorario($this->cidade, 'Longe', [[5, '18:00', '23:00']], new Coordenadas(-20.5, -44.0));

    $this->getJson(route('api.v1.locais.abertos', ['latitude' => -19.6181, 'longitude' => -44.0431, 'raio_km' => 10]))
        ->assertJsonCount(1)
        ->assertJsonPath('0.local.nome', 'Perto')
        ->assertJsonPath('0.distancia_m', 0);
});

it('responde 404 para cidade inexistente ou inativa', function () {
    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'nao-existe']))->assertNotFound();
});
