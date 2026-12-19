<?php

use App\Enums\TipoEvento;
use App\Enums\Visibilidade;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\LocalHorario;
use App\Models\Presenca;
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

function euNaAgenda(): User
{
    $eu = User::factory()->create();
    Sanctum::actingAs($eu);

    return $eu;
}

/**
 * Local com horário e os horários de funcionamento já gerados.
 *
 * @param  list<array{int, string, string}>  $horarios  [dia_semana, abre, fecha]
 */
function localAberto(Cidade $cidade, string $nome, array $horarios): Local
{
    $local = Local::factory()->for($cidade)->create(['nome' => $nome, 'localizacao' => new Coordenadas(-19.6181, -44.0431)]);

    foreach ($horarios as [$dia, $abre, $fecha]) {
        LocalHorario::factory()->for($local)->create(['dia_semana' => $dia, 'abre' => $abre, 'fecha' => $fecha]);
    }

    app(FuncionamentoService::class)->sincronizar($local);

    return $local;
}

/**
 * Horário de funcionamento do local que começa em `iniciaEm`.
 */
function horarioDe(Local $local, string $iniciaEm): Evento
{
    return Evento::query()
        ->where('local_id', $local->id)
        ->where('tipo', TipoEvento::Funcionamento)
        ->where('inicia_em', $iniciaEm)
        ->firstOrFail();
}

function amigoQueVai(User $eu, Evento $evento, string $nome, Visibilidade $visibilidade = Visibilidade::Todos): User
{
    $amigo = User::factory()->create(['name' => $nome]);
    $eu->seguindo()->attach($amigo);
    Presenca::factory()->vou()->visivelPara($visibilidade)->for($evento)->for($amigo)->create();

    return $amigo;
}

it('sem login a agenda não traz amigos', function () {
    localAberto($this->cidade, 'Bar do Dia', [[6, '11:00', '17:00']]);

    $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'fim_de_semana']))
        ->assertOk()
        ->assertJsonPath('data.0.amigos', null);
});

it('conta só quem eu sigo e confirmou "vou" com a presença visível para mim', function () {
    $eu = euNaAgenda();
    $sabado = horarioDe(localAberto($this->cidade, 'Bar do Dia', [[6, '11:00', '17:00']]), '2027-01-16 11:00:00');

    amigoQueVai($eu, $sabado, 'Ana');
    $soParaQuemEleSegue = amigoQueVai($eu, $sabado, 'Bia', Visibilidade::QuemSigo);
    $soParaQuemEleSegue->seguindo()->attach($eu);
    amigoQueVai($eu, $sabado, 'Caio', Visibilidade::QuemSigo); // não me segue
    amigoQueVai($eu, $sabado, 'Davi', Visibilidade::Anonima);
    amigoQueVai($eu, $sabado, 'Eva')->bloqueados()->attach($eu);
    $talvez = User::factory()->create();
    $eu->seguindo()->attach($talvez);
    Presenca::factory()->talvez()->visivelPara(Visibilidade::Todos)->for($sabado)->for($talvez)->create();
    Presenca::factory()->vou()->visivelPara(Visibilidade::Todos)->for($sabado)->create(); // não sigo

    $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'fim_de_semana']))
        ->assertOk()
        ->assertJsonPath('data.0.amigos.total', 2)
        ->assertJsonPath('data.0.amigos.pessoas.*.nome', ['Bia', 'Ana']);
});

it('mostra no card só os 3 primeiros amigos, com o total de todos', function () {
    $eu = euNaAgenda();
    $sabado = horarioDe(localAberto($this->cidade, 'Bar do Dia', [[6, '11:00', '17:00']]), '2027-01-16 11:00:00');

    foreach (['Ana', 'Bia', 'Caio', 'Davi'] as $nome) {
        amigoQueVai($eu, $sabado, $nome);
    }

    $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'fim_de_semana']))
        ->assertOk()
        ->assertJsonPath('data.0.amigos.total', 4)
        ->assertJsonCount(3, 'data.0.amigos.pessoas');
});

it('no dia, os locais aonde vão amigos sobem antes dos mais confirmados', function () {
    $eu = euNaAgenda();
    $cheio = localAberto($this->cidade, 'Cheio', [[6, '18:00', '23:00']]);
    $comAmigo = localAberto($this->cidade, 'Com Amigo', [[6, '11:00', '17:00']]);
    Evento::query()->where('local_id', $cheio->id)->update(['total_vou' => 30]);
    amigoQueVai($eu, horarioDe($comAmigo, '2027-01-16 11:00:00'), 'Ana');
    Evento::factory()->for(Local::factory()->for($this->cidade)->create(['localizacao' => new Coordenadas(-19.6181, -44.0431)]))->create([
        'cidade_id' => $this->cidade->id,
        'titulo' => 'Show',
        'inicia_em' => '2027-01-16 22:00',
    ]);

    $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo', 'periodo' => 'fim_de_semana']))
        ->assertOk()
        ->assertJsonPath('data.*.titulo', ['Show', 'Com Amigo', 'Cheio']);
});

it('em "Abertos agora" os locais aonde vão amigos vêm primeiro entre os abertos', function () {
    $eu = euNaAgenda();
    localAberto($this->cidade, 'Aaa Bar', [[5, '18:00', '02:00']]);
    $comAmigo = localAberto($this->cidade, 'Zzz Bar', [[5, '18:00', '02:00']]);
    amigoQueVai($eu, horarioDe($comAmigo, '2027-01-15 18:00:00'), 'Ana');
    localAberto($this->cidade, 'Abre Tarde', [[5, '22:00', '04:00']]);

    $this->getJson(route('api.v1.locais.abertos', ['cidade' => 'pedro-leopoldo']))
        ->assertOk()
        ->assertJsonPath('*.evento.titulo', ['Zzz Bar', 'Aaa Bar', 'Abre Tarde'])
        ->assertJsonPath('0.evento.amigos.total', 1)
        ->assertJsonPath('1.evento.amigos.total', 0);
});
