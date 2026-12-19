<?php

use App\Enums\Genero;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\LocalExcecao;
use App\Models\LocalHorario;
use App\Models\User;
use App\Services\FuncionamentoService;
use App\Support\Coordenadas;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-15 20:00:00'); // sexta-feira, 20h

    $this->cidade = Cidade::factory()->create([
        'slug' => 'pedro-leopoldo',
        'localizacao' => new Coordenadas(-19.6181, -44.0431),
        'raio_km' => 25,
    ]);
});

/**
 * Local com horário e as noites já geradas, como acontece ao salvar o local no painel.
 *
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

    app(FuncionamentoService::class)->sincronizar($local);

    return $local;
}

it('lista quem está aberto agora e quem abre mais tarde, cada um com a noite dele', function () {
    localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);
    localComHorario($this->cidade, 'Abre Tarde', [[5, '22:00', '04:00']]);
    localComHorario($this->cidade, 'Já Fechou', [[5, '11:00', '15:00']]);
    localComHorario($this->cidade, 'Só Sábado', [[6, '18:00', '23:00']]);
    Local::factory()->for($this->cidade)->create(['nome' => 'Casa de Show']);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.evento.titulo', 'Bar Aberto')
        ->assertJsonPath('0.evento.tipo', 'funcionamento')
        ->assertJsonPath('0.evento.inicia_em', '2027-01-15T18:00:00-03:00')
        ->assertJsonPath('0.aberto_agora', true)
        ->assertJsonPath('0.fecha_em', '2027-01-16T02:00:00-03:00')
        ->assertJsonPath('1.evento.titulo', 'Abre Tarde')
        ->assertJsonPath('1.aberto_agora', false)
        ->assertJsonPath('1.abre_em', '2027-01-15T22:00:00-03:00');
});

it('continua aberto de madrugada na noite que passa da meia-noite', function () {
    localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);
    Carbon::setTestNow('2027-01-16 01:30:00'); // sábado, 1h30

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertJsonCount(1)
        ->assertJsonPath('0.aberto_agora', true)
        ->assertJsonPath('0.evento.inicia_em', '2027-01-15T18:00:00-03:00');
});

it('mostra os da cidade antes das vizinhas e, em cada uma, os abertos primeiro', function () {
    $vizinha = Cidade::factory()->create(['localizacao' => new Coordenadas(-19.65, -44.05)]);
    localComHorario($vizinha, 'Aaa Vizinho', [[5, '18:00', '23:00']], new Coordenadas(-19.65, -44.05));
    localComHorario($this->cidade, 'Abre às 21h', [[5, '21:00', '23:00']]);
    localComHorario($this->cidade, 'Abre às 20h30', [[5, '20:30', '23:00']]);
    localComHorario($this->cidade, 'Zé Aberto', [[5, '18:00', '23:00']]);

    $nomes = collect($this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))->json())
        ->pluck('evento.local.nome')
        ->all();

    expect($nomes)->toBe(['Zé Aberto', 'Abre às 20h30', 'Abre às 21h', 'Aaa Vizinho']);
});

it('aponta para o evento especial quando ele ocupa a noite do bar', function () {
    $local = localComHorario($this->cidade, 'Bar do Show', [[5, '18:00', '02:00']]);
    Evento::factory()->for($local)->create([
        'cidade_id' => $this->cidade->id,
        'titulo' => 'Samba na Sexta',
        'inicia_em' => '2027-01-15 21:00:00',
        'termina_em' => '2027-01-16 01:00:00',
    ]);
    app(FuncionamentoService::class)->sincronizar($local);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertJsonCount(1)
        ->assertJsonPath('0.aberto_agora', true)
        ->assertJsonPath('0.evento.titulo', 'Samba na Sexta')
        ->assertJsonPath('0.evento.tipo', 'especial');
});

it('perto de mim filtra pelo raio e informa a distância', function () {
    localComHorario($this->cidade, 'Perto', [[5, '18:00', '23:00']]);
    localComHorario($this->cidade, 'Longe', [[5, '18:00', '23:00']], new Coordenadas(-20.5, -44.0));

    $this->getJson(route('api.v1.locais.abertos', ['latitude' => -19.6181, 'longitude' => -44.0431, 'raio_km' => 10]))
        ->assertJsonCount(1)
        ->assertJsonPath('0.evento.titulo', 'Perto')
        ->assertJsonPath('0.distancia_m', 0);
});

it('responde 404 para cidade inexistente ou inativa', function () {
    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'nao-existe']))->assertNotFound();
});

describe('noite como evento', function () {
    it('em "hoje" o horário de funcionamento fica só em "Abertos agora", fora da lista de eventos', function () {
        localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);

        $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'hoje']))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    });

    it('no fim de semana entram os locais abertos, de dia ou de noite, para confirmar presença', function () {
        localComHorario($this->cidade, 'Bar do Dia', [[6, '11:00', '17:00']]);

        $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'fim_de_semana']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Bar do Dia')
            ->assertJsonPath('data.0.tipo', 'funcionamento')
            ->assertJsonPath('data.0.inicia_em', '2027-01-16T11:00:00-03:00');
    });

    it('em cada dia mostra os eventos com atração primeiro e depois os locais abertos pelos mais confirmados', function () {
        localComHorario($this->cidade, 'Vazio', [[6, '11:00', '17:00']]);
        $cheio = localComHorario($this->cidade, 'Cheio', [[6, '18:00', '23:00']]);
        localComHorario($this->cidade, 'Domingo', [[0, '10:00', '16:00']]);
        Evento::query()->where('local_id', $cheio->id)->update(['total_vou' => 8]);
        Evento::factory()->for(Local::factory()->for($this->cidade)->create(['localizacao' => new Coordenadas(-19.6181, -44.0431)]))->create([
            'cidade_id' => $this->cidade->id,
            'titulo' => 'Show',
            'inicia_em' => '2027-01-16 22:00',
        ]);

        $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'fim_de_semana']))
            ->assertOk()
            ->assertJsonPath('data.*.titulo', ['Show', 'Cheio', 'Vazio', 'Domingo']);
    });

    it('com "com atração" mostra só os eventos especiais', function () {
        localComHorario($this->cidade, 'Bar do Dia', [[6, '11:00', '17:00']]);

        $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'proximos', 'com_atracao' => 1]))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    });

    it('abre a página da noite com a descrição e o horário da semana do local', function () {
        $local = localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00'], [6, '18:00', '03:00']]);
        $local->update(['descricao' => 'Chope gelado e petiscos.']);
        $noite = Evento::query()->where('tipo', TipoEvento::Funcionamento)->orderBy('inicia_em')->firstOrFail();

        $this->getJson(route('api.v1.eventos.show', $noite->slug))
            ->assertOk()
            ->assertJsonPath('evento.tipo', 'funcionamento')
            ->assertJsonPath('evento.titulo', 'Bar Aberto')
            ->assertJsonPath('descricao', 'Chope gelado e petiscos.')
            ->assertJsonPath('horarios', [
                ['dia_semana' => 5, 'abre' => '18:00', 'fecha' => '02:00'],
                ['dia_semana' => 6, 'abre' => '18:00', 'fecha' => '03:00'],
            ]);
    });

    it('aceita presença na noite, como num evento', function () {
        localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);
        $noite = Evento::query()->where('tipo', TipoEvento::Funcionamento)->orderBy('inicia_em')->firstOrFail();
        $user = User::factory()->create(['data_nascimento' => '2000-05-20', 'genero' => Genero::Mulher]);
        Sanctum::actingAs($user);

        $this->putJson(route('api.v1.eventos.presenca.update', $noite->slug), ['status' => 'vou'])
            ->assertOk()
            ->assertJsonPath('total_vou', 1);

        expect($noite->fresh()?->total_vou)->toBe(1)
            ->and($noite->fresh()?->status)->toBe(StatusEvento::Publicado);
    });
});

it('não mostra em "Abertos agora" o local fechado hoje por exceção', function () {
    $fechado = localComHorario($this->cidade, 'Fechado Hoje', [[5, '18:00', '02:00']]);
    localComHorario($this->cidade, 'Bar Aberto', [[5, '18:00', '02:00']]);
    LocalExcecao::factory()->for($fechado)->create(['data' => '2027-01-15']);
    app(FuncionamentoService::class)->sincronizar($fechado);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertOk()
        ->assertJsonPath('*.evento.titulo', ['Bar Aberto']);
});
