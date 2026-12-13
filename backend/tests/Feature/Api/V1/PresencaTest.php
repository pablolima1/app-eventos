<?php

use App\Enums\Genero;
use App\Enums\StatusUsuario;
use App\Enums\Visibilidade;
use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

/**
 * Usuário com perfil completo, como vem do banco numa requisição real.
 */
function usuarioLogado(array $atributos = []): User
{
    $user = User::factory()->create(['data_nascimento' => '2000-05-20', 'genero' => Genero::Mulher, ...$atributos])->fresh()
        ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

function eventoDeAmanha(array $atributos = []): Evento
{
    return Evento::factory()->create(['inicia_em' => '2027-01-14 21:00', 'termina_em' => null, ...$atributos]);
}

function seguir(User $seguidor, User $seguido): void
{
    $seguidor->seguindo()->attach($seguido);
}

describe('confirmar presença', function () {
    it('confirma com a visibilidade padrão do perfil e copia gênero e idade', function () {
        $user = usuarioLogado(['visibilidade_padrao' => Visibilidade::QuemSigo]);
        $evento = eventoDeAmanha();

        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])
            ->assertOk()
            ->assertJsonPath('presenca.status', 'vou')
            ->assertJsonPath('presenca.visibilidade', 'quem_sigo')
            ->assertJsonPath('total_vou', 1);

        expect(Presenca::query()->sole())
            ->user_id->toBe($user->id)
            ->genero->toBe(Genero::Mulher)
            ->idade->toBe(26);
    });

    it('troca de "vou" para "talvez" sem duplicar e atualiza os totais', function () {
        usuarioLogado();
        $evento = eventoDeAmanha();

        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])->assertOk();
        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'talvez', 'visibilidade' => 'todos'])
            ->assertOk()
            ->assertJsonPath('presenca.visibilidade', 'todos');

        expect(Presenca::query()->count())->toBe(1)
            ->and($evento->refresh())->total_vou->toBe(0)->total_talvez->toBe(1);
    });

    it('desfaz a presença e atualiza os totais', function () {
        $user = usuarioLogado();
        $evento = eventoDeAmanha();
        Presenca::factory()->vou()->for($evento)->for($user)->create();
        Presenca::factory()->vou()->for($evento)->create();

        $this->deleteJson(route('api.v1.eventos.presenca.destroy', $evento->slug))->assertNoContent();

        expect(Presenca::query()->where('user_id', $user->id)->exists())->toBeFalse()
            ->and($evento->refresh()->total_vou)->toBe(1);
    });

    it('exige perfil completo', function () {
        Sanctum::actingAs(User::factory()->semPerfil()->create()->fresh());

        $this->putJson(route('api.v1.eventos.presenca.update', eventoDeAmanha()->slug), ['status' => 'vou'])
            ->assertJsonValidationErrors('perfil');

        expect(Presenca::query()->count())->toBe(0);
    });

    it('não aceita presença em evento cancelado ou que já terminou', function (array $atributos, string $mensagem) {
        usuarioLogado();
        $evento = eventoDeAmanha($atributos);

        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])
            ->assertJsonValidationErrors(['evento' => $mensagem]);
    })->with([
        'cancelado' => [['status' => 'cancelado'], 'cancelado'],
        'terminou' => [['inicia_em' => '2027-01-12 20:00', 'termina_em' => '2027-01-13 02:00'], 'já terminou'],
    ]);

    it('aceita presença em evento que está acontecendo', function () {
        usuarioLogado();
        $evento = eventoDeAmanha(['inicia_em' => '2027-01-13 12:00', 'termina_em' => '2027-01-13 18:00']);

        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])->assertOk();
    });

    it('retorna 404 para rascunho', function () {
        usuarioLogado();

        $this->putJson(route('api.v1.eventos.presenca.update', eventoDeAmanha(['status' => 'rascunho'])->slug), ['status' => 'vou'])
            ->assertNotFound();
    });

    it('exige login', function () {
        $this->putJson(route('api.v1.eventos.presenca.update', eventoDeAmanha()->slug), ['status' => 'vou'])
            ->assertUnauthorized();
    });

    it('mostra a própria presença na página do evento só para quem tem token', function () {
        $user = User::factory()->create();
        $evento = eventoDeAmanha();
        Presenca::factory()->talvez()->for($evento)->for($user)->visivelPara(Visibilidade::Todos)->create();

        $this->getJson(route('api.v1.eventos.show', $evento->slug))->assertJsonPath('minha_presenca', null);

        $this->withToken($user->createToken('app')->plainTextToken)
            ->getJson(route('api.v1.eventos.show', $evento->slug))
            ->assertJsonPath('minha_presenca.status', 'talvez');
    });

    it('lista em "minha agenda" só os eventos que ainda não terminaram', function () {
        $user = usuarioLogado();
        $amanha = eventoDeAmanha();
        $ontem = eventoDeAmanha(['inicia_em' => '2027-01-12 20:00']);
        Presenca::factory()->for($amanha)->for($user)->create();
        Presenca::factory()->for($ontem)->for($user)->create();
        Presenca::factory()->for(eventoDeAmanha())->create();

        $this->getJson(route('api.v1.eu.agenda'))
            ->assertOk()
            ->assertJsonPath('data.*.slug', [$amanha->slug]);
    });
});

describe('quem vai', function () {
    /**
     * @return list<string>
     */
    function quemVaiVisto(Evento $evento): array
    {
        return test()->getJson(route('api.v1.eventos.quem-vai', $evento->slug))->assertOk()->json('data.*.public_id');
    }

    it('aplica a visibilidade escolhida por cada pessoa', function () {
        $visitante = usuarioLogado();
        $evento = eventoDeAmanha();
        $presente = fn (Visibilidade $visibilidade) => Presenca::factory()->for($evento)->visivelPara($visibilidade)->create()->user;

        $paraTodos = $presente(Visibilidade::Todos);
        $anonima = $presente(Visibilidade::Anonima);
        $meSegue = $presente(Visibilidade::QuemSigo);
        seguir($meSegue, $visitante);
        $naoMeSegue = $presente(Visibilidade::QuemSigo);
        seguir($visitante, $naoMeSegue);
        $mutuo = $presente(Visibilidade::Mutuos);
        seguir($mutuo, $visitante);
        seguir($visitante, $mutuo);
        $soEleSegue = $presente(Visibilidade::Mutuos);
        seguir($soEleSegue, $visitante);

        expect(quemVaiVisto($evento))->toEqualCanonicalizing([$paraTodos->public_id, $meSegue->public_id, $mutuo->public_id])
            ->and(quemVaiVisto($evento))->not->toContain($anonima->public_id, $naoMeSegue->public_id, $soEleSegue->public_id);
    });

    it('esconde as duas pessoas quando há bloqueio, nos dois sentidos', function () {
        $visitante = usuarioLogado();
        $evento = eventoDeAmanha();
        $bloqueadaPorMim = Presenca::factory()->for($evento)->visivelPara(Visibilidade::Todos)->create()->user;
        $meBloqueou = Presenca::factory()->for($evento)->visivelPara(Visibilidade::Todos)->create()->user;
        $visitante->bloqueados()->attach($bloqueadaPorMim);
        $meBloqueou->bloqueados()->attach($visitante);

        expect(quemVaiVisto($evento))->toBe([]);
    });

    it('esconde contas suspensas, excluídas e o próprio visitante', function () {
        $visitante = usuarioLogado();
        $evento = eventoDeAmanha();
        Presenca::factory()->for($evento)->for($visitante)->visivelPara(Visibilidade::Todos)->create();
        $suspensa = Presenca::factory()->for($evento)->visivelPara(Visibilidade::Todos)->create()->user;
        $suspensa->forceFill(['status' => StatusUsuario::Suspenso])->save();
        Presenca::factory()->for($evento)->visivelPara(Visibilidade::Todos)->create()->user->delete();

        expect(quemVaiVisto($evento))->toBe([]);
    });

    it('mostra primeiro quem o visitante segue, sem expor dados privados', function () {
        $visitante = usuarioLogado();
        $evento = eventoDeAmanha();
        $seguida = Presenca::factory()->for($evento)->visivelPara(Visibilidade::Todos)->create()->user;
        seguir($visitante, $seguida);
        Presenca::factory()->for($evento)->visivelPara(Visibilidade::Todos)->create();

        $resposta = $this->getJson(route('api.v1.eventos.quem-vai', $evento->slug));

        $resposta->assertJsonPath('data.0.public_id', $seguida->public_id)
            ->assertJsonPath('data.0.voce_segue', true)
            ->assertJsonPath('data.1.voce_segue', false);
        expect($resposta->getContent())->not->toContain('"idade"', '"telefone"', '"data_nascimento"', '"email"');
    });

    it('exige login para ver pessoas', function () {
        $this->getJson(route('api.v1.eventos.quem-vai', eventoDeAmanha()->slug))->assertUnauthorized();
    });
});

describe('visualizações', function () {
    it('conta cada pessoa uma vez por dia', function () {
        $evento = eventoDeAmanha();
        $dispositivo = '0b6e1f5a-8d2c-4c55-9a43-6a0f5f8f2b11';

        $this->postJson(route('api.v1.eventos.visualizacoes', $evento->slug), ['dispositivo' => $dispositivo])->assertNoContent();
        $this->postJson(route('api.v1.eventos.visualizacoes', $evento->slug), ['dispositivo' => $dispositivo])->assertNoContent();
        Carbon::setTestNow('2027-01-14 10:00:00');
        $this->postJson(route('api.v1.eventos.visualizacoes', $evento->slug), ['dispositivo' => $dispositivo])->assertNoContent();

        expect($evento->refresh()->total_visualizacoes)->toBe(2);
    });

    it('conta pelo usuário quando há token, guardando só o hash', function () {
        $user = User::factory()->create();
        $evento = eventoDeAmanha();

        $this->withToken($user->createToken('app')->plainTextToken)
            ->postJson(route('api.v1.eventos.visualizacoes', $evento->slug))
            ->assertNoContent();

        $hash = DB::table('visualizacoes_evento')->value('visitante_hash');
        expect($hash)->toBe(hash_hmac('sha256', "user:{$user->id}", config('app.key')))
            ->and($evento->refresh()->total_visualizacoes)->toBe(1);
    });

    it('exige o identificador do aparelho sem login', function () {
        $this->postJson(route('api.v1.eventos.visualizacoes', eventoDeAmanha()->slug), ['dispositivo' => 'qualquer'])
            ->assertJsonValidationErrors('dispositivo');
    });
});
