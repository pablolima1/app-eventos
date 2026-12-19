<?php

use App\Enums\PapelUsuario;
use App\Enums\StatusUsuario;
use App\Models\Cidade;
use App\Models\ContaSocial;
use App\Models\Presenca;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('acesso', function () {
    it('redireciona visitantes para o login', function () {
        $this->get(route('usuarios.index'))->assertRedirect(route('login'));
    });

    it('retorna 403 para usuários do app', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('usuarios.index'))
            ->assertForbidden();
    });

    it('libera para moderadores', function () {
        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('usuarios.index'))
            ->assertOk();
    });
});

describe('listagem', function () {
    it('lista as contas mais recentes primeiro, com cidade, login social e presenças, sem telefone nem nascimento', function () {
        $admin = User::factory()->admin()->create(['created_at' => now()->subYear()]);
        $cidade = Cidade::factory()->create(['nome' => 'Sete Lagoas']);
        $pessoa = User::factory()->create([
            'name' => 'Ana Souza',
            'instagram' => 'anasouza',
            'cidade_id' => $cidade->id,
            'telefone' => '31999998888',
        ]);
        ContaSocial::factory()->for($pessoa)->create();
        Presenca::factory()->count(2)->for($pessoa)->create();

        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('usuarios/index')
                ->has('usuarios.data', 2)
                ->where('usuarios.data.0.nome', 'Ana Souza')
                ->where('usuarios.data.0.cidade_nome', 'Sete Lagoas')
                ->where('usuarios.data.0.entrou_com', ['Google'])
                ->where('usuarios.data.0.presencas_count', 2)
                ->missing('usuarios.data.0.telefone')
                ->missing('usuarios.data.0.data_nascimento')
                ->where('usuarios.data.1.papel', PapelUsuario::Admin->value)
                ->where('filtros.ordenar', 'created_at')
                ->where('filtros.direcao', 'desc'));
    });

    it('pagina de 20 em 20', function () {
        User::factory()->count(21)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('usuarios.index', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 2)
                ->where('usuarios.meta.total', 22));
    });

    it('busca por nome, e-mail ou Instagram', function (string $busca) {
        User::factory()->create(['name' => 'Bruno Lima', 'email' => 'bruno@exemplo.com', 'instagram' => 'brunolima']);
        User::factory()->create(['name' => 'Carla Dias', 'email' => 'carla@exemplo.com', 'instagram' => 'carladias']);

        $this->actingAs(User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@exemplo.com']))
            ->get(route('usuarios.index', ['busca' => $busca]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 1)
                ->where('usuarios.data.0.nome', 'Bruno Lima'));
    })->with(['bruno l', 'bruno@exemplo', '@brunolima']);

    it('filtra por situação e por papel', function () {
        $suspensa = User::factory()->create(['name' => 'Suspensa']);
        $suspensa->forceFill(['status' => StatusUsuario::Suspenso, 'suspenso_ate' => now()->addWeek()])->save();
        User::factory()->create(['name' => 'Ativa']);
        User::factory()->moderador()->create(['name' => 'Moderadora']);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('usuarios.index', ['status' => 'suspenso']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 1)
                ->where('usuarios.data.0.nome', 'Suspensa')
                ->whereNot('usuarios.data.0.suspenso_ate', null));

        $this->actingAs($admin)
            ->get(route('usuarios.index', ['papel' => 'moderador']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 1)
                ->where('usuarios.data.0.nome', 'Moderadora'));
    });

    it('ordena por nome', function () {
        User::factory()->create(['name' => 'Zeca']);
        User::factory()->create(['name' => 'Bia']);

        $this->actingAs(User::factory()->admin()->create(['name' => 'Mário']))
            ->get(route('usuarios.index', ['ordenar' => 'name', 'direcao' => 'asc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('usuarios.data.0.nome', 'Bia')
                ->where('usuarios.data.2.nome', 'Zeca'));
    });

    it('mostra perfil incompleto sem nome e esconde contas excluídas', function () {
        User::factory()->semPerfil()->create(['name' => '']);
        User::factory()->create(['name' => 'Excluída'])->delete();

        $this->actingAs(User::factory()->admin()->create(['created_at' => now()->subDay()]))
            ->get(route('usuarios.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 2)
                ->where('usuarios.data.0.nome', null));
    });

    it('recusa filtros inválidos', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('usuarios.index', ['status' => 'qualquer', 'ordenar' => 'email']))
            ->assertSessionHasErrors(['status', 'ordenar']);
    });
});
