<?php

use App\Enums\MotivoDenuncia;
use App\Enums\StatusDenuncia;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function denunciante(): User
{
    $user = User::factory()->create()->fresh() ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

it('denuncia uma pessoa e a denúncia entra aberta na fila', function () {
    $eu = denunciante();
    $ana = User::factory()->create();

    $this->postJson(route('api.v1.denuncias.store'), [
        'tipo' => 'user', 'alvo' => $ana->public_id, 'motivo' => 'assedio', 'descricao' => 'Mandou mensagens.',
    ])->assertAccepted();

    expect(Denuncia::query()->sole())
        ->denunciante_id->toBe($eu->id)
        ->denunciavel_type->toBe('user')
        ->denunciavel_id->toBe($ana->id)
        ->motivo->toBe(MotivoDenuncia::Assedio)
        ->status->toBe(StatusDenuncia::Aberta);
});

it('denuncia um evento pelo slug', function () {
    denunciante();
    $evento = Evento::factory()->create();

    $this->postJson(route('api.v1.denuncias.store'), ['tipo' => 'evento', 'alvo' => $evento->slug, 'motivo' => 'spam'])
        ->assertAccepted();

    expect(Denuncia::query()->sole())->denunciavel_type->toBe('evento')->denunciavel_id->toBe($evento->id);
});

it('não duplica a denúncia enquanto a anterior não foi analisada', function () {
    denunciante();
    $ana = User::factory()->create();
    $dados = ['tipo' => 'user', 'alvo' => $ana->public_id];

    $this->postJson(route('api.v1.denuncias.store'), [...$dados, 'motivo' => 'spam'])->assertAccepted();
    $this->postJson(route('api.v1.denuncias.store'), [...$dados, 'motivo' => 'perfil_falso'])->assertAccepted();

    expect(Denuncia::query()->sole()->motivo)->toBe(MotivoDenuncia::PerfilFalso);

    Denuncia::query()->update(['status' => StatusDenuncia::Resolvida]);
    $this->postJson(route('api.v1.denuncias.store'), [...$dados, 'motivo' => 'spam'])->assertAccepted();

    expect(Denuncia::query()->count())->toBe(2);
});

it('não deixa denunciar a própria conta', function () {
    $eu = denunciante();

    $this->postJson(route('api.v1.denuncias.store'), ['tipo' => 'user', 'alvo' => $eu->public_id, 'motivo' => 'spam'])
        ->assertJsonValidationErrors('alvo');
});

it('responde 404 para alvo inexistente ou evento em rascunho', function () {
    denunciante();
    $rascunho = Evento::factory()->create(['status' => StatusEvento::Rascunho]);

    $this->postJson(route('api.v1.denuncias.store'), ['tipo' => 'user', 'alvo' => '01nao-existe', 'motivo' => 'spam'])->assertNotFound();
    $this->postJson(route('api.v1.denuncias.store'), ['tipo' => 'evento', 'alvo' => $rascunho->slug, 'motivo' => 'spam'])->assertNotFound();
});

it('valida tipo, motivo e exige descrição quando o motivo é "outro"', function () {
    denunciante();
    $ana = User::factory()->create();

    $this->postJson(route('api.v1.denuncias.store'), ['tipo' => 'local', 'alvo' => 'x', 'motivo' => 'xingou'])
        ->assertJsonValidationErrors(['tipo', 'motivo']);
    $this->postJson(route('api.v1.denuncias.store'), ['tipo' => 'user', 'alvo' => $ana->public_id, 'motivo' => 'outro'])
        ->assertJsonValidationErrors(['descricao' => 'Conte o que aconteceu.']);
});

it('exige login', function () {
    $this->postJson(route('api.v1.denuncias.store'), [])->assertUnauthorized();
});

it('avisa que o local estava fechado no horário de funcionamento', function () {
    denunciante();
    $horario = Evento::factory()->create(['tipo' => TipoEvento::Funcionamento]);

    $this->postJson(route('api.v1.denuncias.store'), [
        'tipo' => 'evento', 'alvo' => $horario->slug, 'motivo' => 'local_fechado',
    ])->assertAccepted();

    expect(Denuncia::query()->sole()->motivo)->toBe(MotivoDenuncia::LocalFechado);
});

it('só aceita "estava fechado" para o horário de funcionamento de um local', function () {
    denunciante();
    $especial = Evento::factory()->create();

    $this->postJson(route('api.v1.denuncias.store'), [
        'tipo' => 'evento', 'alvo' => $especial->slug, 'motivo' => 'local_fechado',
    ])->assertUnprocessable()->assertJsonValidationErrors('motivo');
});
