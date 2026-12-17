<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
});

function comFoto(?string $avatar = null): User
{
    $user = User::factory()->create(['avatar_path' => $avatar])->fresh() ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

it('grava a foto quadrada em WebP e devolve o perfil com a URL', function () {
    $user = comFoto();

    $resposta = $this->post(route('api.v1.eu.foto.update'), [
        'foto' => UploadedFile::fake()->image('eu.jpg', 1200, 900),
    ], ['Accept' => 'application/json'])->assertCreated();

    $caminho = $user->refresh()->avatar_path;
    expect($caminho)->toStartWith('avatares/')->toEndWith('.webp')
        ->and($resposta->json('avatar_url'))->toBe(Storage::disk('public')->url((string) $caminho));

    $info = getimagesizefromstring((string) Storage::disk('public')->get((string) $caminho));
    expect($info)->{0}->toBe(512)->{1}->toBe(512)->mime->toBe('image/webp');
});

it('troca a foto e apaga o arquivo anterior', function () {
    Storage::disk('public')->put('avatares/antiga.webp', 'foto');
    $user = comFoto('avatares/antiga.webp');

    $this->post(route('api.v1.eu.foto.update'), [
        'foto' => UploadedFile::fake()->image('nova.png', 400, 400),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect($user->refresh()->avatar_path)->not->toBe('avatares/antiga.webp');
    Storage::disk('public')->assertMissing('avatares/antiga.webp');
});

it('recusa arquivo que não é foto ou foto pequena demais', function (UploadedFile $arquivo, string $erro) {
    comFoto();

    $this->post(route('api.v1.eu.foto.update'), ['foto' => $arquivo], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors(['foto' => $erro]);
})->with([
    'PDF' => [fn () => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'), 'Envie uma foto em JPG, PNG ou WebP.'],
    'pequena' => [fn () => UploadedFile::fake()->image('mini.jpg', 150, 150), 'A foto precisa ter pelo menos 200 × 200 pixels.'],
]);

it('remove a foto', function () {
    Storage::disk('public')->put('avatares/ana.webp', 'foto');
    $user = comFoto('avatares/ana.webp');

    $this->deleteJson(route('api.v1.eu.foto.destroy'))
        ->assertOk()
        ->assertJsonPath('avatar_url', null);

    expect($user->refresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing('avatares/ana.webp');
});

it('exige login', function () {
    $this->postJson(route('api.v1.eu.foto.update'))->assertUnauthorized();
});
