<?php

use App\Enums\Genero;
use App\Enums\ProvedorSocial;
use App\Jobs\RecalcularTermometro;
use App\Models\Denuncia;
use App\Models\DocumentoLegal;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

function titular(array $atributos = []): User
{
    $user = User::factory()->create([
        'name' => 'Ana Souza',
        'email' => 'ana@exemplo.com.br',
        'telefone' => '31987654321',
        'data_nascimento' => '2000-05-20',
        'genero' => Genero::Mulher,
        'instagram' => 'ana.souza',
        ...$atributos,
    ])->fresh() ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

describe('baixar meus dados', function () {
    it('entrega perfil, presenças, vínculos e aceites num arquivo JSON', function () {
        $user = titular();
        $evento = Evento::factory()->create(['titulo' => 'Samba de Sábado']);
        Presenca::factory()->for($evento)->for($user)->create(['status' => 'vou']);
        $user->contasSociais()->create(['provedor' => ProvedorSocial::Google, 'provedor_id' => 'g-1', 'email' => 'ana@gmail.com']);
        $user->seguindo()->attach(User::factory()->create(['name' => 'Bruno']));
        $user->locaisSeguidos()->attach(Local::factory()->create(['nome' => 'Bar do Zé']));
        $documento = DocumentoLegal::factory()->create(['versao' => '1.0']);
        $user->consentimentos()->create(['documento_legal_id' => $documento->id, 'aceito_em' => now()]);

        $this->getJson(route('api.v1.eu.dados'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="meus-dados.json"')
            ->assertJsonPath('perfil.nome', 'Ana Souza')
            ->assertJsonPath('perfil.data_nascimento', '2000-05-20')
            ->assertJsonPath('perfil.telefone', '(31) 98765-4321')
            ->assertJsonPath('presencas.0.evento', 'Samba de Sábado')
            ->assertJsonPath('presencas.0.status', 'vou')
            ->assertJsonPath('contas_vinculadas.0.provedor', 'google')
            ->assertJsonPath('seguindo', ['Bruno'])
            ->assertJsonPath('locais_seguidos', ['Bar do Zé'])
            ->assertJsonPath('aceites.0.documento', 'Termos de uso')
            ->assertJsonPath('aceites.0.versao', '1.0');
    });

    it('exige login', function () {
        $this->getJson(route('api.v1.eu.dados'))->assertUnauthorized();
    });
});

describe('excluir conta', function () {
    it('apaga presenças e vínculos, anonimiza os dados e recalcula o evento', function () {
        Queue::fake();
        $user = titular();
        $outro = User::factory()->create();
        $evento = Evento::factory()->create();
        Presenca::factory()->for($evento)->for($user)->create(['status' => 'vou']);
        Presenca::factory()->for($evento)->for($outro)->create(['status' => 'vou']);
        $evento->forceFill(['total_vou' => 2])->save();
        $user->seguindo()->attach($outro);
        $outro->seguindo()->attach($user);
        $outro->bloqueados()->attach($user);
        $user->contasSociais()->create(['provedor' => ProvedorSocial::Google, 'provedor_id' => 'g-1', 'email' => null]);
        $user->createToken('iPhone');
        $denuncia = Denuncia::factory()->create(['denunciante_id' => $user->id]);

        $this->deleteJson(route('api.v1.eu.destroy'))->assertNoContent();

        $apagado = User::withTrashed()->findOrFail($user->id);

        expect($apagado)
            ->trashed()->toBeTrue()
            ->name->toBe('Conta excluída')
            ->email->toBeNull()
            ->telefone->toBeNull()
            ->data_nascimento->toBeNull()
            ->genero->toBeNull()
            ->instagram->toBeNull()
            ->and(Presenca::query()->where('user_id', $user->id)->exists())->toBeFalse()
            ->and($evento->refresh()->total_vou)->toBe(1)
            ->and($outro->seguindo()->count())->toBe(0)
            ->and($outro->seguidores()->count())->toBe(0)
            ->and($outro->bloqueados()->count())->toBe(0)
            ->and($apagado->contasSociais()->count())->toBe(0)
            ->and($apagado->tokens()->count())->toBe(0)
            ->and($denuncia->refresh()->denunciante_id)->toBe($user->id);

        Queue::assertPushed(RecalcularTermometro::class);
    });

    it('apaga a foto do perfil', function () {
        Storage::fake('public');
        Storage::disk('public')->put('avatares/ana.webp', 'foto');
        titular(['avatar_path' => 'avatares/ana.webp']);

        $this->deleteJson(route('api.v1.eu.destroy'))->assertNoContent();

        Storage::disk('public')->assertMissing('avatares/ana.webp');
    });

    it('deixa o mesmo celular criar uma conta nova depois', function () {
        $user = titular();

        $this->deleteJson(route('api.v1.eu.destroy'))->assertNoContent();

        expect(User::query()->where('telefone', '31987654321')->exists())->toBeFalse()
            ->and(User::withTrashed()->find($user->id)?->telefone)->toBeNull();
    });

    it('exige login', function () {
        $this->deleteJson(route('api.v1.eu.destroy'))->assertUnauthorized();
    });
});
