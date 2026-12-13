<?php

use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusSugestao;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\SugestaoEvento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00');
    $this->cidade = Cidade::factory()->create(['slug' => 'lagoa-santa', 'ativa' => true]);
});

function sugestaoValida(array $dados = []): array
{
    return [
        'cidade' => 'lagoa-santa',
        'local_nome' => 'Bar do Zé',
        'titulo' => 'Samba da Sexta',
        'descricao' => null,
        'inicia_em' => '2027-01-15T21:00',
        'termina_em' => null,
        'preco_tipo' => 'pago',
        'preco_min' => 2000,
        'link' => 'https://www.instagram.com/p/abc123',
        'relacao' => 'local',
        'contato_nome' => 'Zé',
        'contato_telefone' => '(31) 98765-4321',
        'site' => '',
        ...$dados,
    ];
}

describe('envio pelo app', function () {
    it('recebe a sugestão sem login', function () {
        $this->postJson(route('api.v1.sugestoes-evento.store'), sugestaoValida())->assertAccepted();

        expect(SugestaoEvento::query()->sole())
            ->cidade_id->toBe($this->cidade->id)
            ->contato_telefone->toBe('31987654321')
            ->preco_min->toBe(2000)
            ->status->toBe(StatusSugestao::Pendente)
            ->enviada_por->toBeNull();
    });

    it('liga a sugestão à conta quando a pessoa está logada', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.sugestoes-evento.store'), sugestaoValida())->assertAccepted();

        expect(SugestaoEvento::query()->sole()->enviada_por)->toBe($user->id);
    });

    it('recusa cidade desativada, data passada, entrada paga sem valor e robôs', function () {
        Cidade::factory()->create(['slug' => 'betim', 'ativa' => false]);

        $this->postJson(route('api.v1.sugestoes-evento.store'), sugestaoValida([
            'cidade' => 'betim',
            'inicia_em' => '2027-01-10T21:00',
            'preco_min' => null,
            'site' => 'https://spam.example',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['cidade', 'inicia_em', 'preco_min', 'site']);

        expect(SugestaoEvento::query()->count())->toBe(0);
    });

    it('limita a 5 envios por hora', function () {
        foreach (range(1, 5) as $_) {
            $this->postJson(route('api.v1.sugestoes-evento.store'), sugestaoValida())->assertAccepted();
        }

        $this->postJson(route('api.v1.sugestoes-evento.store'), sugestaoValida())->assertTooManyRequests();
    });
});

describe('fila no painel', function () {
    it('fica fechada para usuários do app', function () {
        $sugestao = SugestaoEvento::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('sugestoes.index'))->assertForbidden();
        $this->actingAs($user)->post(route('sugestoes.recusar', $sugestao), ['motivo' => 'x'])->assertForbidden();
    });

    it('lista as pendentes, mais antigas primeiro', function () {
        SugestaoEvento::factory()->create(['titulo' => 'Nova', 'created_at' => now()]);
        SugestaoEvento::factory()->create(['titulo' => 'Antiga', 'created_at' => now()->subDay()]);
        SugestaoEvento::factory()->recusada()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('sugestoes.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('sugestoes/index')
                ->has('sugestoes.data', 2)
                ->where('sugestoes.data.0.titulo', 'Antiga'));
    });

    it('abre o cadastro de evento preenchido, com o local de mesmo nome já marcado', function () {
        $local = Local::factory()->create(['cidade_id' => $this->cidade->id, 'nome' => 'Bar do Zé']);
        $sugestao = SugestaoEvento::factory()->create([
            'cidade_id' => $this->cidade->id,
            'local_nome' => 'bar do zé',
            'titulo' => 'Samba da Sexta',
            'link' => 'https://www.instagram.com/p/abc123',
        ]);

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('eventos.create', ['sugestao' => $sugestao->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('eventos/create')
                ->where('sugestao.id', $sugestao->id)
                ->where('formulario.local_id', $local->id)
                ->where('formulario.titulo', 'Samba da Sexta')
                ->where('formulario.fonte', FonteEvento::Parceiro->value)
                ->where('formulario.fonte_url', 'https://www.instagram.com/p/abc123'));
    });

    it('aprova a sugestão ao cadastrar o evento', function () {
        $local = Local::factory()->create(['cidade_id' => $this->cidade->id]);
        $sugestao = SugestaoEvento::factory()->create(['cidade_id' => $this->cidade->id]);
        $moderador = User::factory()->moderador()->create();

        $this->actingAs($moderador)->post(route('eventos.store'), [
            'local_id' => $local->id,
            'titulo' => 'Samba da Sexta',
            'inicia_em' => '2027-01-15T21:00',
            'preco_tipo' => PrecoTipo::Gratuito->value,
            'status' => 'publicado',
            'fonte' => FonteEvento::Parceiro->value,
            'sugestao_id' => $sugestao->id,
        ])->assertRedirect(route('sugestoes.index'));

        $evento = Evento::query()->sole();

        expect($sugestao->refresh())
            ->status->toBe(StatusSugestao::Aprovada)
            ->evento_id->toBe($evento->id)
            ->analisada_por->toBe($moderador->id);
    });

    it('não aprova duas vezes a mesma sugestão', function () {
        $local = Local::factory()->create(['cidade_id' => $this->cidade->id]);
        $sugestao = SugestaoEvento::factory()->recusada()->create();

        $this->actingAs(User::factory()->moderador()->create())->post(route('eventos.store'), [
            'local_id' => $local->id,
            'titulo' => 'Samba',
            'inicia_em' => '2027-01-15T21:00',
            'preco_tipo' => PrecoTipo::Gratuito->value,
            'status' => 'publicado',
            'fonte' => FonteEvento::Parceiro->value,
            'sugestao_id' => $sugestao->id,
        ])->assertSessionHasErrors('sugestao');

        expect(Evento::query()->count())->toBe(0);
    });

    it('recusa com motivo', function () {
        $sugestao = SugestaoEvento::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('sugestoes.recusar', $sugestao), ['motivo' => 'Evento repetido.'])
            ->assertRedirect(route('sugestoes.index'));

        expect($sugestao->refresh())
            ->status->toBe(StatusSugestao::Recusada)
            ->motivo_recusa->toBe('Evento repetido.');
    });
});
