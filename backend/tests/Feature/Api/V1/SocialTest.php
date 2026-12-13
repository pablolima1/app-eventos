<?php

use App\Enums\Genero;
use App\Enums\StatusUsuario;
use App\Enums\Visibilidade;
use App\Models\Evento;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

function eu(): User
{
    $user = User::factory()->create()->fresh() ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

function bloqueio(User $bloqueador, User $bloqueado): void
{
    $bloqueador->bloqueados()->attach($bloqueado);
}

describe('perfil de outra pessoa', function () {
    it('mostra nome, bio e Instagram, e se um segue o outro', function () {
        $eu = eu();
        $ana = User::factory()->create(['name' => 'Ana', 'bio' => 'Samba', 'instagram' => 'ana']);
        $ana->seguindo()->attach($eu);

        $this->getJson(route('api.v1.pessoas.show', $ana->public_id))
            ->assertOk()
            ->assertJsonPath('nome', 'Ana')
            ->assertJsonPath('instagram', 'ana')
            ->assertJsonPath('voce_segue', false)
            ->assertJsonPath('segue_voce', true)
            ->assertJsonMissingPath('telefone')
            ->assertJsonMissingPath('data_nascimento');
    });

    it('esconde quem tem bloqueio com o visitante, em qualquer sentido', function () {
        $eu = eu();
        $bloqueada = User::factory()->create();
        $meBloqueou = User::factory()->create();
        bloqueio($eu, $bloqueada);
        bloqueio($meBloqueou, $eu);

        $this->getJson(route('api.v1.pessoas.show', $bloqueada->public_id))->assertNotFound();
        $this->getJson(route('api.v1.pessoas.show', $meBloqueou->public_id))->assertNotFound();
    });

    it('esconde contas excluídas', function () {
        eu();
        $pessoa = User::factory()->create();
        $pessoa->delete();

        $this->getJson(route('api.v1.pessoas.show', $pessoa->public_id))->assertNotFound();
    });

    it('esconde contas suspensas e banidas', function (StatusUsuario $status) {
        eu();
        $pessoa = User::factory()->create(['status' => $status]);

        $this->getJson(route('api.v1.pessoas.show', $pessoa->public_id))->assertNotFound();
    })->with([StatusUsuario::Suspenso, StatusUsuario::Banido]);

    it('exige login', function () {
        $this->getJson(route('api.v1.pessoas.show', User::factory()->create()->public_id))->assertUnauthorized();
    });
});

describe('seguir', function () {
    it('segue e deixa de seguir, sem duplicar', function () {
        $eu = eu();
        $ana = User::factory()->create();

        $this->putJson(route('api.v1.pessoas.seguir', $ana->public_id))->assertOk()->assertJsonPath('voce_segue', true);
        $this->putJson(route('api.v1.pessoas.seguir', $ana->public_id))->assertOk();

        expect($eu->seguindo()->pluck('users.id')->all())->toBe([$ana->id]);

        $this->deleteJson(route('api.v1.pessoas.deixar-de-seguir', $ana->public_id))->assertNoContent();

        expect($eu->seguindo()->count())->toBe(0);
    });

    it('não deixa seguir a si mesmo nem quem tem bloqueio', function () {
        $eu = eu();
        $meBloqueou = User::factory()->create();
        bloqueio($meBloqueou, $eu);

        $this->putJson(route('api.v1.pessoas.seguir', $eu->public_id))->assertJsonValidationErrors('pessoa');
        $this->putJson(route('api.v1.pessoas.seguir', $meBloqueou->public_id))->assertNotFound();

        expect($eu->seguindo()->count())->toBe(0);
    });

    it('lista quem eu sigo, mais recentes primeiro, dizendo quem me segue de volta', function () {
        $eu = eu();
        [$ana, $bruno] = User::factory()->count(2)->create();
        $this->putJson(route('api.v1.pessoas.seguir', $ana->public_id));
        Carbon::setTestNow(now()->addMinute());
        $this->putJson(route('api.v1.pessoas.seguir', $bruno->public_id));
        $ana->seguindo()->attach($eu);

        $this->getJson(route('api.v1.eu.seguindo'))
            ->assertOk()
            ->assertJsonPath('data.0.public_id', $bruno->public_id)
            ->assertJsonPath('data.0.segue_voce', false)
            ->assertJsonPath('data.1.public_id', $ana->public_id)
            ->assertJsonPath('data.1.segue_voce', true)
            ->assertJsonPath('meta.total', 2);
    });
});

describe('bloquear', function () {
    it('bloqueia, desfaz o seguir nos dois sentidos e esconde a presença na lista de quem vai', function () {
        $eu = eu();
        $ana = User::factory()->create(['data_nascimento' => '2000-01-01', 'genero' => Genero::Mulher]);
        $eu->seguindo()->attach($ana);
        $ana->seguindo()->attach($eu);
        $evento = Evento::factory()->create(['inicia_em' => '2027-01-14 21:00']);
        Presenca::factory()->for($evento)->for($ana)->create(['visibilidade' => Visibilidade::Todos]);

        $this->getJson(route('api.v1.eventos.quem-vai', $evento->slug))->assertJsonCount(1, 'data');

        $this->putJson(route('api.v1.pessoas.bloquear', $ana->public_id))->assertNoContent();

        expect($eu->seguindo()->count())->toBe(0)
            ->and($ana->seguindo()->count())->toBe(0);

        $this->getJson(route('api.v1.eventos.quem-vai', $evento->slug))->assertJsonCount(0, 'data');
        $this->getJson(route('api.v1.eu.bloqueados'))->assertJsonPath('data.0.public_id', $ana->public_id);

        $this->deleteJson(route('api.v1.pessoas.desbloquear', $ana->public_id))->assertNoContent();

        expect($eu->bloqueados()->count())->toBe(0);
    });

    it('deixa bloquear quem já me bloqueou, sem revelar o bloqueio dela', function () {
        $eu = eu();
        $ana = User::factory()->create();
        bloqueio($ana, $eu);

        $this->putJson(route('api.v1.pessoas.bloquear', $ana->public_id))->assertNoContent();

        expect($eu->bloqueados()->count())->toBe(1);
    });

    it('não deixa bloquear a si mesmo', function () {
        $eu = eu();

        $this->putJson(route('api.v1.pessoas.bloquear', $eu->public_id))->assertJsonValidationErrors('pessoa');
    });
});
