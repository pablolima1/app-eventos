<?php

use App\Enums\ProvedorSocial;
use App\Enums\StatusUsuario;
use App\Mail\CodigoDeLogin;
use App\Models\ContaSocial;
use App\Models\User;
use App\Services\Contracts\EnviadorDeCodigo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Guarda os códigos "enviados" para o teste ler.
 */
final class EnviadorDeCodigoFake implements EnviadorDeCodigo
{
    /** @var array<string, string> */
    public array $enviados = [];

    public function enviar(string $telefone, string $codigo): void
    {
        $this->enviados[$telefone] = $codigo;
    }
}

beforeEach(function () {
    $this->enviador = new EnviadorDeCodigoFake;
    $this->app->instance(EnviadorDeCodigo::class, $this->enviador);
    config(['services.google.client_id' => 'client-id-do-app']);
});

function pedirCodigo(string $telefone = '31987654321'): string
{
    test()->postJson(route('api.v1.auth.telefone.codigo'), ['telefone' => $telefone])->assertAccepted();

    return test()->enviador->enviados['31987654321'];
}

function pedirCodigoPorEmail(string $email = 'ana@gmail.com'): string
{
    test()->postJson(route('api.v1.auth.email.codigo'), ['email' => $email])->assertAccepted();

    $codigo = null;
    Mail::assertSent(CodigoDeLogin::class, function (CodigoDeLogin $mail) use (&$codigo): bool {
        $codigo = $mail->codigo;

        return $mail->hasTo('ana@gmail.com');
    });

    return (string) $codigo;
}

function fakeGoogle(array $dados = []): void
{
    Http::fake(['oauth2.googleapis.com/*' => Http::response([
        'iss' => 'https://accounts.google.com',
        'aud' => 'client-id-do-app',
        'sub' => 'google-123',
        'email' => 'Ana@Gmail.com',
        'email_verified' => 'true',
        'name' => 'Ana Souza',
        ...$dados,
    ])]);
}

describe('login por telefone', function () {
    it('envia o código e cria a conta na primeira entrada', function () {
        $codigo = pedirCodigo('+55 (31) 98765-4321');

        $resposta = $this->postJson(route('api.v1.auth.telefone.entrar'), [
            'telefone' => '(31) 98765-4321', 'codigo' => $codigo, 'dispositivo' => 'iPhone',
        ]);

        $resposta->assertOk()
            ->assertJsonPath('novo_usuario', true)
            ->assertJsonPath('usuario.telefone', '(31) 98765-4321')
            ->assertJsonPath('usuario.perfil_completo', false);

        $user = User::query()->where('telefone', '31987654321')->sole();
        expect($user->telefone_verificado_em)->not->toBeNull()
            ->and($user->tokens()->sole()->name)->toBe('iPhone');

        $this->withToken($resposta->json('token'))->getJson(route('api.v1.eu.show'))
            ->assertOk()
            ->assertJsonPath('public_id', $user->public_id);
    });

    it('entra na conta existente', function () {
        $user = User::factory()->create(['telefone' => '31987654321']);

        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => pedirCodigo()])
            ->assertOk()
            ->assertJsonPath('novo_usuario', false)
            ->assertJsonPath('usuario.public_id', $user->public_id);
    });

    it('aceita o código uma vez só', function () {
        $codigo = pedirCodigo();
        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => $codigo])->assertOk();

        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => $codigo])
            ->assertJsonValidationErrors(['codigo' => 'Código expirado']);
    });

    it('recusa código errado e invalida o código depois de 5 tentativas', function () {
        $codigo = pedirCodigo();
        $errado = $codigo === '111111' ? '222222' : '111111';

        foreach (range(1, 4) as $_) {
            $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => $errado])
                ->assertJsonValidationErrors(['codigo' => 'Código incorreto.']);
        }

        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => $errado])
            ->assertJsonValidationErrors(['codigo' => 'Muitas tentativas']);
        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => $codigo])
            ->assertJsonValidationErrors(['codigo' => 'Código expirado']);
    });

    it('expira o código depois de 10 minutos', function () {
        $codigo = pedirCodigo();
        Carbon::setTestNow(now()->addMinutes(11));

        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => $codigo])
            ->assertJsonValidationErrors(['codigo' => 'Código expirado']);
    });

    it('limita o reenvio a um código por minuto', function () {
        pedirCodigo();

        $this->postJson(route('api.v1.auth.telefone.codigo'), ['telefone' => '31987654321'])
            ->assertJsonValidationErrors(['telefone' => 'Aguarde']);

        Carbon::setTestNow(now()->addSeconds(61));
        $this->postJson(route('api.v1.auth.telefone.codigo'), ['telefone' => '31987654321'])->assertAccepted();
    });

    it('recusa telefone que não é celular', function (string $telefone) {
        $this->postJson(route('api.v1.auth.telefone.codigo'), ['telefone' => $telefone])
            ->assertJsonValidationErrors('telefone');

        expect($this->enviador->enviados)->toBe([]);
    })->with(['fixo' => '3132345678', 'sem DDD' => '987654321', 'vazio' => '']);

    it('barra contas suspensas ou banidas', function (array $atributos) {
        User::factory()->create(['telefone' => '31987654321'])->forceFill($atributos)->save();

        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => pedirCodigo()])
            ->assertForbidden();
    })->with([
        'banida' => [['status' => StatusUsuario::Banido]],
        'suspensa até amanhã' => [['status' => StatusUsuario::Suspenso, 'suspenso_ate' => now()->addDay()]],
    ]);

    it('libera a conta quando a suspensão já venceu', function () {
        User::factory()->create(['telefone' => '31987654321'])
            ->forceFill(['status' => StatusUsuario::Suspenso, 'suspenso_ate' => now()->subDay()])->save();

        $this->postJson(route('api.v1.auth.telefone.entrar'), ['telefone' => '31987654321', 'codigo' => pedirCodigo()])
            ->assertOk();
    });
});

describe('login por e-mail', function () {
    beforeEach(fn () => Mail::fake());

    it('envia o código e cria a conta com o e-mail verificado', function () {
        $codigo = pedirCodigoPorEmail(' Ana@Gmail.com ');

        $resposta = $this->postJson(route('api.v1.auth.email.entrar'), [
            'email' => 'ana@gmail.com', 'codigo' => $codigo, 'dispositivo' => 'Android',
        ]);

        $resposta->assertOk()
            ->assertJsonPath('novo_usuario', true)
            ->assertJsonPath('usuario.email', 'ana@gmail.com')
            ->assertJsonPath('usuario.perfil_completo', false);

        $user = User::query()->where('email', 'ana@gmail.com')->sole();
        expect($user->email_verified_at)->not->toBeNull()
            ->and($user->tokens()->sole()->name)->toBe('Android');
    });

    it('entra na conta que já tem o e-mail, como a criada pelo Google', function () {
        $user = User::factory()->create(['email' => 'ana@gmail.com']);

        $this->postJson(route('api.v1.auth.email.entrar'), ['email' => 'Ana@gmail.com', 'codigo' => pedirCodigoPorEmail()])
            ->assertOk()
            ->assertJsonPath('novo_usuario', false)
            ->assertJsonPath('usuario.public_id', $user->public_id);
    });

    it('aceita o código uma vez só', function () {
        $codigo = pedirCodigoPorEmail();
        $this->postJson(route('api.v1.auth.email.entrar'), ['email' => 'ana@gmail.com', 'codigo' => $codigo])->assertOk();

        $this->postJson(route('api.v1.auth.email.entrar'), ['email' => 'ana@gmail.com', 'codigo' => $codigo])
            ->assertJsonValidationErrors(['codigo' => 'Código expirado']);
    });

    it('não aceita o código de outro e-mail', function () {
        $codigo = pedirCodigoPorEmail();

        $this->postJson(route('api.v1.auth.email.entrar'), ['email' => 'bia@gmail.com', 'codigo' => $codigo])
            ->assertJsonValidationErrors(['codigo' => 'Código expirado']);
    });

    it('manda o código no assunto e no corpo do e-mail', function () {
        $mail = new CodigoDeLogin('482913');

        $mail->assertHasSubject('Seu código de acesso: 482913');
        $mail->assertSeeInHtml('482913');
        $mail->assertSeeInText('10 minutos');
    });

    it('recusa código errado', function () {
        $codigo = pedirCodigoPorEmail();

        $this->postJson(route('api.v1.auth.email.entrar'), ['email' => 'ana@gmail.com', 'codigo' => $codigo === '111111' ? '222222' : '111111'])
            ->assertJsonValidationErrors(['codigo' => 'Código incorreto.']);
    });

    it('limita o reenvio a um código por minuto', function () {
        pedirCodigoPorEmail();

        $this->postJson(route('api.v1.auth.email.codigo'), ['email' => 'ana@gmail.com'])
            ->assertJsonValidationErrors(['email' => 'Aguarde']);
        Mail::assertSentCount(1);
    });

    it('recusa e-mail inválido', function (string $email) {
        $this->postJson(route('api.v1.auth.email.codigo'), ['email' => $email])
            ->assertJsonValidationErrors('email');

        Mail::assertNothingSent();
    })->with(['sem arroba' => 'ana.gmail.com', 'vazio' => '']);

    it('barra contas banidas', function () {
        User::factory()->create(['email' => 'ana@gmail.com'])->forceFill(['status' => StatusUsuario::Banido])->save();

        $this->postJson(route('api.v1.auth.email.entrar'), ['email' => 'ana@gmail.com', 'codigo' => pedirCodigoPorEmail()])
            ->assertForbidden();
    });
});

describe('login com Google', function () {
    it('cria a conta com nome e e-mail verificado', function () {
        fakeGoogle();

        $this->postJson(route('api.v1.auth.google'), ['id_token' => 'token-do-google'])
            ->assertOk()
            ->assertJsonPath('novo_usuario', true)
            ->assertJsonPath('usuario.nome', 'Ana Souza')
            ->assertJsonPath('usuario.email', 'ana@gmail.com');

        $user = User::query()->where('email', 'ana@gmail.com')->sole();
        expect($user->email_verified_at)->not->toBeNull()
            ->and($user->contasSociais()->sole()->provedor_id)->toBe('google-123');
    });

    it('vincula ao usuário que já tem o mesmo e-mail', function () {
        fakeGoogle();
        $user = User::factory()->create(['email' => 'ana@gmail.com']);

        $this->postJson(route('api.v1.auth.google'), ['id_token' => 'token-do-google'])
            ->assertOk()
            ->assertJsonPath('novo_usuario', false)
            ->assertJsonPath('usuario.public_id', $user->public_id);

        expect(ContaSocial::query()->sole()->user_id)->toBe($user->id);
    });

    it('não vincula por e-mail que o Google não verificou', function () {
        fakeGoogle(['email_verified' => 'false']);
        $existente = User::factory()->create(['email' => 'ana@gmail.com']);

        $this->postJson(route('api.v1.auth.google'), ['id_token' => 'token-do-google'])
            ->assertOk()
            ->assertJsonPath('novo_usuario', true)
            ->assertJsonPath('usuario.email', null);

        expect(ContaSocial::query()->sole()->user_id)->not->toBe($existente->id);
    });

    it('entra pela conta Google já vinculada', function () {
        fakeGoogle();
        $user = User::factory()->create();
        ContaSocial::factory()->for($user)->create(['provedor' => ProvedorSocial::Google, 'provedor_id' => 'google-123']);

        $this->postJson(route('api.v1.auth.google'), ['id_token' => 'token-do-google'])
            ->assertOk()
            ->assertJsonPath('usuario.public_id', $user->public_id);
    });

    it('recusa token inválido ou emitido para outro app', function (array $resposta, int $status) {
        Http::fake(['oauth2.googleapis.com/*' => Http::response($resposta, $status)]);

        $this->postJson(route('api.v1.auth.google'), ['id_token' => 'token'])
            ->assertJsonValidationErrors('id_token');

        expect(User::query()->count())->toBe(0);
    })->with([
        'token inválido' => [['error' => 'invalid_token'], 400],
        'outro app' => [['iss' => 'https://accounts.google.com', 'aud' => 'outro-app', 'sub' => '1'], 200],
        'outro emissor' => [['iss' => 'https://evil.example', 'aud' => 'client-id-do-app', 'sub' => '1'], 200],
    ]);
});

describe('sessão', function () {
    it('exige token nas rotas do usuário', function () {
        $this->getJson(route('api.v1.eu.show'))->assertUnauthorized();
    });

    it('sai revogando só o token deste aparelho', function () {
        $user = User::factory()->create();
        $celular = $user->createToken('celular')->plainTextToken;
        $user->createToken('notebook');

        $this->withToken($celular)->postJson(route('api.v1.auth.sair'))->assertNoContent();

        expect($user->tokens()->pluck('name')->all())->toBe(['notebook']);
    });

    it('barra quem foi suspenso depois de entrar', function () {
        $user = User::factory()->create();
        $token = $user->createToken('celular')->plainTextToken;
        $user->forceFill(['status' => StatusUsuario::Banido])->save();

        $this->withToken($token)->getJson(route('api.v1.eu.show'))->assertForbidden();
    });
});
