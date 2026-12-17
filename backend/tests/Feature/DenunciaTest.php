<?php

use App\Enums\MotivoDenuncia;
use App\Enums\StatusDenuncia;
use App\Enums\StatusEvento;
use App\Enums\StatusUsuario;
use App\Enums\TipoAcaoModeracao;
use App\Models\AcaoModeracao;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

function denunciaContra(User|Evento $alvo, array $atributos = []): Denuncia
{
    return Denuncia::factory()->create([
        'denunciavel_type' => $alvo instanceof User ? 'user' : 'evento',
        'denunciavel_id' => $alvo->id,
        ...$atributos,
    ]);
}

function moderador(): User
{
    return User::factory()->moderador()->create();
}

describe('acesso', function () {
    it('retorna 403 para usuários do app', function (string $method, string $rota) {
        $denuncia = denunciaContra(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->{$method}(route($rota, $rota === 'denuncias.index' ? [] : $denuncia))
            ->assertForbidden();
    })->with([
        ['get', 'denuncias.index'],
        ['get', 'denuncias.show'],
        ['post', 'denuncias.resolver'],
        ['post', 'denuncias.descartar'],
        ['post', 'denuncias.reativar'],
    ]);
});

describe('fila', function () {
    it('mostra as pendentes, mais antigas primeiro, com o total de denúncias do alvo', function () {
        $ana = User::factory()->create(['name' => 'Ana']);
        $antiga = denunciaContra($ana, ['created_at' => now()->subDays(2)]);
        denunciaContra($ana, ['created_at' => now()->subDay()]);
        denunciaContra(User::factory()->create(), ['status' => StatusDenuncia::Resolvida]);

        $this->actingAs(moderador())
            ->get(route('denuncias.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('denuncias/index')
                ->has('denuncias.data', 2)
                ->where('denuncias.data.0.id', $antiga->id)
                ->where('denuncias.data.0.alvo_nome', 'Ana')
                ->where('denuncias.data.0.denuncias_pendentes_do_alvo', 2)
                ->where('filtros.situacao', 'pendentes'));
    });

    it('filtra por situação e tipo de alvo', function () {
        denunciaContra(User::factory()->create(), ['status' => StatusDenuncia::Descartada]);
        $evento = denunciaContra(Evento::factory()->create(), ['status' => StatusDenuncia::Descartada]);

        $this->actingAs(moderador())
            ->get(route('denuncias.index', ['situacao' => 'descartadas', 'tipo' => 'evento']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('denuncias.data', 1)
                ->where('denuncias.data.0.id', $evento->id));
    });

    it('mostra o alvo, as outras denúncias e o histórico de moderação', function () {
        $ana = User::factory()->create(['name' => 'Ana', 'instagram' => 'ana']);
        $denuncia = denunciaContra($ana);
        denunciaContra($ana, ['status' => StatusDenuncia::Resolvida]);
        AcaoModeracao::factory()->create(['user_id' => $ana->id, 'acao' => TipoAcaoModeracao::Advertencia]);

        $this->actingAs(moderador())
            ->get(route('denuncias.show', $denuncia))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('denuncias/show')
                ->where('alvo.nome', 'Ana')
                ->where('alvo.instagram', 'ana')
                ->missing('alvo.telefone')
                ->has('outras', 1)
                ->has('historico', 1)
                ->where('historico.0.acao', 'advertencia'));
    });

    it('abre denúncia de conta excluída sem quebrar', function () {
        $ana = User::factory()->create();
        $denuncia = denunciaContra($ana);
        $ana->delete();

        $this->actingAs(moderador())
            ->get(route('denuncias.show', $denuncia))
            ->assertInertia(fn (Assert $page) => $page
                ->where('alvo', null)
                ->where('denuncia.alvo_nome', 'Removido ou excluído'));
    });
});

describe('decisões', function () {
    it('suspende a pessoa, encerra as sessões e resolve todas as denúncias pendentes dela', function () {
        $moderador = moderador();
        $ana = User::factory()->create();
        $ana->createToken('iPhone');
        $denuncia = denunciaContra($ana);
        $outra = denunciaContra($ana);
        $deOutroAlvo = denunciaContra(User::factory()->create());

        $this->actingAs($moderador)
            ->post(route('denuncias.resolver', $denuncia), ['acao' => 'suspensao', 'dias' => 7, 'motivo' => 'Assédio confirmado.'])
            ->assertRedirect(route('denuncias.index'));

        expect($ana->refresh())
            ->status->toBe(StatusUsuario::Suspenso)
            ->suspenso_ate->toDateString()->toBe('2027-01-20')
            ->and($ana->tokens()->count())->toBe(0)
            ->and($denuncia->refresh()->status)->toBe(StatusDenuncia::Resolvida)
            ->and($denuncia->resolvida_por)->toBe($moderador->id)
            ->and($outra->refresh()->status)->toBe(StatusDenuncia::Resolvida)
            ->and($deOutroAlvo->refresh()->status)->toBe(StatusDenuncia::Aberta)
            ->and(AcaoModeracao::query()->sole())
            ->acao->toBe(TipoAcaoModeracao::Suspensao)
            ->user_id->toBe($ana->id)
            ->moderador_id->toBe($moderador->id)
            ->denuncia_id->toBe($denuncia->id);
    });

    it('bane a pessoa', function () {
        $ana = User::factory()->create();

        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', denunciaContra($ana)), ['acao' => 'banimento', 'motivo' => 'Perfil falso.']);

        expect($ana->refresh()->status)->toBe(StatusUsuario::Banido);
    });

    it('remove bio, Instagram e foto da pessoa', function () {
        Storage::fake('public');
        Storage::disk('public')->put('avatares/ana.webp', 'foto');
        $ana = User::factory()->create(['name' => 'Ana', 'bio' => 'ofensa', 'instagram' => 'spam', 'avatar_path' => 'avatares/ana.webp']);

        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', denunciaContra($ana)), ['acao' => 'remocao_conteudo', 'motivo' => 'Bio ofensiva.']);

        expect($ana->refresh())->bio->toBeNull()->instagram->toBeNull()->avatar_path->toBeNull()->name->toBe('Ana')
            ->status->toBe(StatusUsuario::Ativo);
        Storage::disk('public')->assertMissing('avatares/ana.webp');
    });

    it('tira o evento da agenda', function () {
        $evento = Evento::factory()->create(['status' => StatusEvento::Publicado]);

        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', denunciaContra($evento)), ['acao' => 'remocao_conteudo', 'motivo' => 'Evento falso.']);

        expect($evento->refresh()->status)->toBe(StatusEvento::Rascunho)
            ->and(AcaoModeracao::query()->sole()->user_id)->toBeNull();
    });

    it('resolve sem ação, sem registrar punição', function () {
        $denuncia = denunciaContra(User::factory()->create());

        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', $denuncia), ['acao' => null, 'motivo' => 'Já foi corrigido.']);

        expect($denuncia->refresh()->status)->toBe(StatusDenuncia::Resolvida)
            ->and(AcaoModeracao::query()->count())->toBe(0);
    });

    it('recusa ação que não cabe no alvo', function (callable $alvo, string $acao) {
        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', denunciaContra($alvo())), ['acao' => $acao, 'dias' => 3, 'motivo' => 'Motivo qualquer.'])
            ->assertSessionHasErrors('acao');

        expect(AcaoModeracao::query()->count())->toBe(0);
    })->with([
        'suspender evento' => [fn () => Evento::factory()->create(), 'suspensao'],
        'banir alguém da equipe' => [fn () => User::factory()->admin()->create(), 'banimento'],
    ]);

    it('não decide de novo uma denúncia encerrada', function () {
        $denuncia = denunciaContra(User::factory()->create(), ['status' => StatusDenuncia::Descartada]);

        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', $denuncia), ['acao' => 'banimento', 'motivo' => 'Tarde demais.'])
            ->assertSessionHasErrors(['acao' => 'Esta denúncia já foi encerrada.']);
    });

    it('valida motivo e dias de suspensão', function () {
        $denuncia = denunciaContra(User::factory()->create());

        $this->actingAs(moderador())
            ->post(route('denuncias.resolver', $denuncia), ['acao' => 'suspensao', 'motivo' => ''])
            ->assertSessionHasErrors(['motivo', 'dias']);
    });

    it('descarta só a denúncia escolhida', function () {
        $ana = User::factory()->create();
        $denuncia = denunciaContra($ana);
        $outra = denunciaContra($ana, ['motivo' => MotivoDenuncia::Assedio]);

        $this->actingAs(moderador())->post(route('denuncias.descartar', $denuncia))->assertRedirect(route('denuncias.index'));

        expect($denuncia->refresh()->status)->toBe(StatusDenuncia::Descartada)
            ->and($outra->refresh()->status)->toBe(StatusDenuncia::Aberta);
    });

    it('reativa uma conta banida e registra no histórico', function () {
        $ana = User::factory()->create(['status' => StatusUsuario::Banido]);
        $denuncia = denunciaContra($ana, ['status' => StatusDenuncia::Resolvida]);

        $this->actingAs(moderador())
            ->post(route('denuncias.reativar', $denuncia), ['motivo' => 'Recurso aceito.'])
            ->assertSessionHasNoErrors();

        expect($ana->refresh()->status)->toBe(StatusUsuario::Ativo)
            ->and(AcaoModeracao::query()->sole()->acao)->toBe(TipoAcaoModeracao::Reativacao);
    });
});

it('reativa sozinha a conta quando a suspensão vence', function () {
    $ana = User::factory()->create(['status' => StatusUsuario::Suspenso, 'suspenso_ate' => now()->subMinute()])->fresh()
        ?? throw new RuntimeException('Usuário não encontrado.');

    $this->actingAs($ana, 'sanctum')->getJson(route('api.v1.eu.show'))->assertOk();

    expect($ana->refresh()->status)->toBe(StatusUsuario::Ativo);
});
