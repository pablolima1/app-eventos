<?php

use App\Enums\Genero;
use App\Models\Consentimento;
use App\Models\DocumentoLegal;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
});

/**
 * Termos e política em vigor, na versão informada.
 *
 * @return array{0: DocumentoLegal, 1: DocumentoLegal}
 */
function documentosVigentes(string $versao = '1.0'): array
{
    return [
        DocumentoLegal::factory()->create(['versao' => $versao, 'publicado_em' => now()->subDay(), 'conteudo' => "## Regras\n\nTexto <script>alert(1)</script>"]),
        DocumentoLegal::factory()->privacidade()->create(['versao' => $versao, 'publicado_em' => now()->subDay()]),
    ];
}

function entrarComo(User $user): User
{
    $user = $user->fresh() ?? throw new RuntimeException('Usuário não encontrado.');
    Sanctum::actingAs($user);

    return $user;
}

describe('documentos em vigor', function () {
    it('lista a versão em vigor de cada documento, ignorando as antigas e as agendadas', function () {
        documentosVigentes('1.0');
        DocumentoLegal::factory()->create(['versao' => '0.9', 'publicado_em' => now()->subMonth()]);
        DocumentoLegal::factory()->create(['versao' => '2.0', 'publicado_em' => now()->addDay()]);

        $this->getJson(route('api.v1.legal.index'))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.tipo', 'termos_uso')
            ->assertJsonPath('0.versao', '1.0')
            ->assertJsonPath('0.html', null)
            ->assertJsonPath('1.tipo', 'privacidade');
    });

    it('mostra o texto em HTML, sem HTML cru do conteúdo', function () {
        documentosVigentes();

        $html = $this->getJson(route('api.v1.legal.show', 'termos_uso'))
            ->assertOk()
            ->assertJsonPath('titulo', 'Termos de uso')
            ->json('html');

        expect($html)->toContain('<h2>Regras</h2>')->not->toContain('<script>');
    });

    it('responde 404 para documento sem versão publicada ou tipo desconhecido', function () {
        $this->getJson(route('api.v1.legal.show', 'privacidade'))->assertNotFound();
        $this->getJson('/api/v1/legal/cookies')->assertNotFound();
    });
});

describe('aceite', function () {
    it('avisa no perfil que faltam aceitar os termos e registra o aceite com o IP', function () {
        [$termos, $privacidade] = documentosVigentes();
        $user = entrarComo(User::factory()->create());

        $this->getJson(route('api.v1.eu.show'))->assertJsonPath('termos_pendentes', true);

        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['termos_uso' => '1.0', 'privacidade' => '1.0']])
            ->assertCreated()
            ->assertJsonPath('termos_pendentes', false);

        expect(Consentimento::query()->where('user_id', $user->id)->pluck('documento_legal_id')->sort()->values()->all())
            ->toBe([$termos->id, $privacidade->id])
            ->and(Consentimento::query()->first()?->ip)->toBe('127.0.0.1');

        $this->getJson(route('api.v1.eu.show'))->assertJsonPath('termos_pendentes', false);
    });

    it('pede novo aceite quando sai uma versão nova, sem perder o aceite antigo', function () {
        documentosVigentes();
        $user = entrarComo(User::factory()->create());
        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['termos_uso' => '1.0', 'privacidade' => '1.0']])->assertCreated();

        DocumentoLegal::factory()->create(['versao' => '1.1', 'publicado_em' => now()]);

        $this->getJson(route('api.v1.eu.show'))->assertJsonPath('termos_pendentes', true);

        // Basta enviar a versão do que mudou.
        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['termos_uso' => '1.1']])
            ->assertJsonPath('termos_pendentes', false);

        expect($user->consentimentos()->count())->toBe(3);
    });

    it('recusa o aceite de uma versão que não é mais a vigente', function () {
        documentosVigentes('2.0');
        entrarComo(User::factory()->create());

        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['termos_uso' => '1.0', 'privacidade' => '2.0']])
            ->assertJsonValidationErrors(['versoes' => 'Termos de uso foi atualizada']);

        expect(Consentimento::query()->count())->toBe(0);
    });

    it('valida o formato das versões', function () {
        entrarComo(User::factory()->create());

        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['cookies' => '1.0']])->assertJsonValidationErrors('versoes');
        $this->postJson(route('api.v1.eu.termos'), [])->assertJsonValidationErrors('versoes');
    });

    it('exige login para aceitar', function () {
        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['termos_uso' => '1.0']])->assertUnauthorized();
    });

    it('só deixa confirmar presença depois de aceitar os termos em vigor', function () {
        documentosVigentes();
        entrarComo(User::factory()->create(['data_nascimento' => '2000-05-20', 'genero' => Genero::Mulher]));
        $evento = Evento::factory()->create(['inicia_em' => '2027-01-14 21:00', 'termina_em' => null]);

        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])
            ->assertJsonValidationErrors('termos');

        $this->postJson(route('api.v1.eu.termos'), ['versoes' => ['termos_uso' => '1.0', 'privacidade' => '1.0']])->assertCreated();

        $this->putJson(route('api.v1.eventos.presenca.update', $evento->slug), ['status' => 'vou'])->assertOk();
    });
});
