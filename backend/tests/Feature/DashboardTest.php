<?php

use App\Enums\StatusUsuario;
use App\Models\User;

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
