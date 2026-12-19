<?php

use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Models\Atracao;
use App\Models\Categoria;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function dadosEvento(Local $local, array $overrides = []): array
{
    return [
        'local_id' => $local->id,
        'titulo' => 'Sextou com Pagode',
        'descricao' => null,
        'inicia_em' => '2027-01-15T21:00',
        'termina_em' => '2027-01-16T02:00',
        'preco_tipo' => 'pago',
        'preco_min' => 2000,
        'preco_max' => 5000,
        'link_ingresso' => 'https://ingressos.exemplo.com.br/sextou',
        'status' => 'publicado',
        'fonte' => 'instagram',
        'fonte_url' => null,
        'categoria_ids' => [],
        'atracao_ids' => [],
        ...$overrides,
    ];
}

beforeEach(function () {
    Carbon::setTestNow('2027-01-10 12:00:00');
});

describe('acesso', function () {
    it('retorna 403 para usuários do app', function (string $method, string $uri) {
        $evento = Evento::factory()->create();

        $this->actingAs(User::factory()->create())
            ->{$method}(str_replace('{id}', (string) $evento->id, $uri))
            ->assertForbidden();
    })->with([
        ['get', '/eventos'],
        ['get', '/eventos/create'],
        ['post', '/eventos'],
        ['put', '/eventos/{id}'],
        ['post', '/eventos/{id}/duplicar'],
        ['delete', '/eventos/{id}'],
    ]);

    it('retorna 403 quando um moderador tenta excluir', function () {
        $evento = Evento::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->delete(route('eventos.destroy', $evento))
            ->assertForbidden();
    });
});

describe('listagem', function () {
    it('lista os próximos eventos em ordem cronológica por padrão', function () {
        $depois = Evento::factory()->create(['inicia_em' => '2027-01-20 21:00', 'termina_em' => null]);
        $antes = Evento::factory()->create(['inicia_em' => '2027-01-12 21:00', 'termina_em' => null]);
        Evento::factory()->create(['inicia_em' => '2027-01-05 21:00', 'termina_em' => null]);

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('eventos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eventos/index')
                ->has('eventos.data', 2)
                ->where('eventos.data.0.id', $antes->id)
                ->where('eventos.data.1.id', $depois->id)
                ->where('filtros.periodo', 'proximos')
            );
    });

    it('mantém nos próximos o evento que ainda está acontecendo', function () {
        $agora = Evento::factory()->create(['inicia_em' => '2027-01-10 10:00', 'termina_em' => '2027-01-10 14:00']);

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('eventos.index'))
            ->assertInertia(fn (Assert $page) => $page->where('eventos.data.0.id', $agora->id));
    });

    it('lista os passados do mais recente para o mais antigo', function () {
        $antigo = Evento::factory()->create(['inicia_em' => '2027-01-01 21:00']);
        $recente = Evento::factory()->create(['inicia_em' => '2027-01-08 21:00']);
        Evento::factory()->create(['inicia_em' => '2027-01-20 21:00']);

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('eventos.index', ['periodo' => 'passados']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('eventos.data', 2)
                ->where('eventos.data.0.id', $recente->id)
                ->where('eventos.data.1.id', $antigo->id)
            );
    });

    it('filtra por status e busca pelo título', function () {
        Evento::factory()->rascunho()->create(['titulo' => 'Sextou Rascunho']);
        Evento::factory()->create(['titulo' => 'Sextou Publicado']);
        Evento::factory()->rascunho()->create(['titulo' => 'Baile']);

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('eventos.index', ['status' => 'rascunho', 'busca' => 'sextou']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('eventos.data', 1)
                ->where('eventos.data.0.titulo', 'Sextou Rascunho')
            );
    });
});

describe('cadastro', function () {
    it('cadastra o evento na cidade do local, com slug, criador e data de publicação', function () {
        $local = Local::factory()->create();
        $user = User::factory()->moderador()->create();

        $this->actingAs($user)
            ->post(route('eventos.store'), dadosEvento($local))
            ->assertRedirect(route('eventos.index'));

        $evento = Evento::query()->sole();
        expect($evento->cidade_id)->toBe($local->cidade_id)
            ->and($evento->slug)->toBe('sextou-com-pagode-15-01')
            ->and($evento->criado_por)->toBe($user->id)
            ->and($evento->inicia_em->format('Y-m-d H:i'))->toBe('2027-01-15 21:00')
            ->and($evento->preco_min)->toBe(2000)
            ->and($evento->publicado_em?->toDateTimeString())->toBe('2027-01-10 12:00:00');
    });

    it('salva as atrações na ordem informada e as categorias', function () {
        $local = Local::factory()->create();
        [$primeira, $segunda] = Atracao::factory()->count(2)->create();
        $categoria = Categoria::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('eventos.store'), dadosEvento($local, [
                'atracao_ids' => [$segunda->id, $primeira->id],
                'categoria_ids' => [$categoria->id],
            ]));

        $evento = Evento::query()->sole();
        expect($evento->atracoes()->pluck('atracoes.id')->all())->toBe([$segunda->id, $primeira->id])
            ->and($evento->categorias()->pluck('categorias.id')->all())->toBe([$categoria->id]);
    });

    it('descarta os preços quando o evento não é pago', function () {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('eventos.store'), dadosEvento($local, ['preco_tipo' => 'gratuito']));

        expect(Evento::query()->sole())
            ->preco_tipo->toBe(PrecoTipo::Gratuito)
            ->preco_min->toBeNull()
            ->preco_max->toBeNull();
    });

    it('não define data de publicação para rascunhos', function () {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('eventos.store'), dadosEvento($local, ['status' => 'rascunho']));

        expect(Evento::query()->sole()->publicado_em)->toBeNull();
    });

    it('volta para o cadastro com o mesmo local ao salvar e cadastrar outro', function () {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('eventos.store'), [...dadosEvento($local), 'continuar' => true])
            ->assertRedirect(route('eventos.create', ['local_id' => $local->id]));
    });

    it('rejeita dados inválidos', function (Closure $overrides, string $campo) {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('eventos.store'), dadosEvento($local, $overrides()))
            ->assertSessionHasErrors($campo);

        expect(Evento::query()->count())->toBe(0);
    })->with([
        'sem título' => [fn () => ['titulo' => ''], 'titulo'],
        'local excluído' => [fn () => ['local_id' => Local::factory()->trashed()->create()->id], 'local_id'],
        'data em outro formato' => [fn () => ['inicia_em' => '15/01/2027 21:00'], 'inicia_em'],
        'término antes do início' => [fn () => ['termina_em' => '2027-01-15T20:00'], 'termina_em'],
        'preço máximo menor que o mínimo' => [fn () => ['preco_max' => 1000], 'preco_max'],
        'atração excluída' => [fn () => ['atracao_ids' => [Atracao::factory()->trashed()->create()->id]], 'atracao_ids.0'],
        'atração repetida' => [fn () => ['atracao_ids' => array_fill(0, 2, Atracao::factory()->create()->id)], 'atracao_ids.0'],
    ]);
});

describe('edição', function () {
    it('carrega o formulário com os valores atuais', function () {
        $evento = Evento::factory()->create(['inicia_em' => '2027-01-15 21:00']);
        $atracao = Atracao::factory()->create();
        $evento->atracoes()->attach($atracao, ['ordem' => 0]);

        $this->actingAs(User::factory()->moderador()->create())
            ->get(route('eventos.edit', $evento))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('eventos/edit')
                ->where('formulario.inicia_em', '2027-01-15T21:00')
                ->where('formulario.atracao_ids', [$atracao->id])
            );
    });

    it('atualiza o evento mantendo o slug e acompanhando a cidade do novo local', function () {
        $evento = Evento::factory()->create(['slug' => 'slug-original']);
        $novoLocal = Local::factory()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->put(route('eventos.update', $evento), dadosEvento($novoLocal, ['titulo' => 'Novo título']))
            ->assertRedirect(route('eventos.index'));

        expect($evento->fresh())
            ->titulo->toBe('Novo título')
            ->slug->toBe('slug-original')
            ->cidade_id->toBe($novoLocal->cidade_id);
    });

    it('define a data de publicação ao publicar um rascunho e a mantém depois', function () {
        $evento = Evento::factory()->rascunho()->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->put(route('eventos.update', $evento), dadosEvento($evento->local));

        expect($evento->fresh()?->publicado_em?->toDateTimeString())->toBe('2027-01-10 12:00:00');

        Carbon::setTestNow('2027-01-11 12:00:00');
        $this->put(route('eventos.update', $evento), dadosEvento($evento->local));

        expect($evento->fresh()?->publicado_em?->toDateTimeString())->toBe('2027-01-10 12:00:00');
    });
});

describe('capa', function () {
    beforeEach(fn () => Storage::fake('public'));

    it('salva a capa enviada no cadastro em WebP', function () {
        $local = Local::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('eventos.store'), dadosEvento($local, ['capa' => UploadedFile::fake()->image('flyer.jpg', 1080, 1350)]))
            ->assertRedirect(route('eventos.index'));

        $capa = Evento::query()->sole()->capa;
        expect($capa?->larguras)->toBe([480, 960, 1080])
            ->and($capa?->altura)->toBe(1350);
        Storage::disk('public')->assertExists($capa?->caminho(1080) ?? '');
    });

    it('troca a capa na edição e apaga os arquivos antigos', function () {
        $evento = Evento::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('eventos.update', $evento), [
            ...dadosEvento($evento->local), '_method' => 'put', 'capa' => UploadedFile::fake()->image('a.jpg', 800, 800),
        ])->assertSessionHasNoErrors();
        $antiga = $evento->refresh()->capa;

        $this->actingAs($admin)->post(route('eventos.update', $evento), [
            ...dadosEvento($evento->local), '_method' => 'put', 'capa' => UploadedFile::fake()->image('b.jpg', 900, 900),
        ])->assertSessionHasNoErrors();

        expect($evento->refresh()->capa?->largura)->toBe(900);
        Storage::disk('public')->assertMissing($antiga?->caminho(800) ?? '');
    });

    it('mantém a capa quando o formulário não envia arquivo, e remove quando pedido', function () {
        $evento = Evento::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put(route('eventos.update', $evento), [
            ...dadosEvento($evento->local), 'capa' => UploadedFile::fake()->image('a.jpg', 800, 800),
        ]);

        $this->actingAs($admin)->put(route('eventos.update', $evento), dadosEvento($evento->local));
        expect($evento->refresh()->capa)->not->toBeNull();

        $this->actingAs($admin)->put(route('eventos.update', $evento), [...dadosEvento($evento->local), 'remover_capa' => true]);
        expect($evento->refresh()->capa)->toBeNull()
            ->and(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('recusa arquivo que não é imagem', function (Closure $arquivo) {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('eventos.store'), dadosEvento(Local::factory()->create(), ['capa' => $arquivo()]))
            ->assertSessionHasErrors('capa');

        expect(Evento::query()->count())->toBe(0);
    })->with([
        'PDF' => [fn () => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')],
        'SVG' => [fn () => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml')],
    ]);

    it('aceita capa com menos de 600 px de largura', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('eventos.store'), dadosEvento(Local::factory()->create(), ['capa' => UploadedFile::fake()->image('a.jpg', 500, 500)]))
            ->assertSessionHasNoErrors();

        expect(Evento::query()->sole()->capa?->larguras)->toBe([480, 500]);
    });

    it('copia a capa ao duplicar, para cada evento ter a sua', function () {
        $evento = Evento::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put(route('eventos.update', $evento), [
            ...dadosEvento($evento->local), 'capa' => UploadedFile::fake()->image('a.jpg', 800, 800),
        ]);

        $this->actingAs($admin)->post(route('eventos.duplicar', $evento));

        $copia = Evento::query()->whereKeyNot($evento->id)->sole();
        expect($copia->capa?->pasta)->not->toBe($evento->refresh()->capa?->pasta);
        Storage::disk('public')->assertExists($copia->capa?->caminho(800) ?? '');
    });
});

describe('duplicação', function () {
    it('cria um rascunho uma semana depois, com as mesmas atrações e categorias', function () {
        $original = Evento::factory()->create([
            'inicia_em' => '2027-01-15 21:00',
            'termina_em' => '2027-01-16 02:00',
            'link_ingresso' => 'https://ingressos.exemplo.com.br/x',
        ]);
        $atracoes = Atracao::factory()->count(2)->create();
        $original->atracoes()->attach($atracoes[1], ['ordem' => 0]);
        $original->atracoes()->attach($atracoes[0], ['ordem' => 1]);
        $original->categorias()->attach(Categoria::factory()->create());
        Presenca::factory()->for($original)->create();

        $this->actingAs(User::factory()->moderador()->create())
            ->post(route('eventos.duplicar', $original))
            ->assertRedirect();

        $copia = Evento::query()->whereKeyNot($original->id)->sole();
        expect($copia->status)->toBe(StatusEvento::Rascunho)
            ->and($copia->inicia_em->format('Y-m-d H:i'))->toBe('2027-01-22 21:00')
            ->and($copia->termina_em?->format('Y-m-d H:i'))->toBe('2027-01-23 02:00')
            ->and($copia->slug)->not->toBe($original->slug)
            ->and($copia->link_ingresso)->toBeNull()
            ->and($copia->publicado_em)->toBeNull()
            ->and($copia->presencas()->count())->toBe(0)
            ->and($copia->atracoes()->pluck('atracoes.id')->all())->toBe([$atracoes[1]->id, $atracoes[0]->id])
            ->and($copia->categorias()->count())->toBe(1);
    });
});

it('exclui o evento (soft delete)', function () {
    $evento = Evento::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('eventos.destroy', $evento))
        ->assertSessionHasNoErrors();

    $this->assertSoftDeleted($evento);
});
