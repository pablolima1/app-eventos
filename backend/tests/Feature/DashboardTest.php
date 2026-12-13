<?php

use App\Enums\StatusEvento;
use App\Enums\StatusUsuario;
use App\Models\Cidade;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('membros da equipe acessam o painel', function (string $papel) {
    $user = User::factory()->{$papel}()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
})->with(['admin', 'moderador']);

test('usuários do app não acessam o painel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('membros da equipe suspensos não acessam o painel', function () {
    $user = User::factory()->admin()->create();
    $user->forceFill(['status' => StatusUsuario::Suspenso])->save();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

test('mostra os números da última semana, os eventos em alta e a agenda por cidade', function () {
    Carbon::setTestNow('2027-01-13 15:00:00');

    $cidade = Cidade::factory()->create(['nome' => 'Confins', 'ativa' => true]);
    Cidade::factory()->create(['nome' => 'Betim', 'ativa' => false]);
    $local = Local::factory()->create(['cidade_id' => $cidade->id]);
    $quente = Evento::factory()->create(['cidade_id' => $cidade->id, 'local_id' => $local->id, 'titulo' => 'Samba', 'inicia_em' => '2027-01-15 21:00', 'total_vou' => 40]);
    Evento::factory()->create(['cidade_id' => $cidade->id, 'local_id' => $local->id, 'inicia_em' => '2027-02-01 21:00', 'total_vou' => 5]);
    Evento::factory()->create(['cidade_id' => $cidade->id, 'local_id' => $local->id, 'inicia_em' => '2027-01-14 21:00', 'status' => StatusEvento::Rascunho]);

    // 3 confirmações nesta semana (2 hoje) e 2 na semana anterior: +50%.
    Presenca::factory()->count(2)->create(['evento_id' => $quente->id, 'created_at' => now()]);
    Presenca::factory()->create(['evento_id' => $quente->id, 'created_at' => now()->subDays(3)]);
    Presenca::factory()->count(2)->create(['evento_id' => $quente->id, 'created_at' => now()->subDays(10)]);

    User::query()->update(['created_at' => now()->subMonth()]);
    $admin = User::factory()->admin()->create();
    Denuncia::factory()->create(['denunciante_id' => $admin->id, 'denunciavel_id' => $admin->id]);
    Denuncia::factory()->resolvida()->create(['denunciante_id' => $admin->id, 'denunciavel_id' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('resumo.eventos_proxima_semana', 1)
            ->where('resumo.confirmacoes_semana', 3)
            ->where('resumo.confirmacoes_variacao', 50)
            ->where('resumo.novas_contas_variacao', null)
            ->where('resumo.denuncias_pendentes', 1)
            ->has('resumo.confirmacoes_por_dia', 30)
            ->where('resumo.confirmacoes_por_dia.29', ['dia' => '2027-01-13', 'total' => 2])
            ->where('resumo.confirmacoes_por_dia.26', ['dia' => '2027-01-10', 'total' => 1])
            ->where('resumo.eventos_em_alta.0.titulo', 'Samba')
            ->has('resumo.eventos_em_alta', 2)
            ->has('resumo.cidades', 1)
            ->where('resumo.cidades.0.nome', 'Confins')
            ->where('resumo.cidades.0.eventos_semana', 1)
            ->where('resumo.cidades.0.eventos_mes', 2));
});
