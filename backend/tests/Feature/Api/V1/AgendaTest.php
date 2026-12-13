<?php

use App\Enums\Genero;
use App\Models\Atracao;
use App\Models\Categoria;
use App\Models\Cidade;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Support\Coordenadas;
use App\Support\Imagem;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 15:00:00'); // quarta-feira
});

/**
 * Pedro Leopoldo e um local no centro dela.
 *
 * @return array{0: Cidade, 1: Local}
 */
function pedroLeopoldo(): array
{
    $cidade = Cidade::factory()->create([
        'slug' => 'pedro-leopoldo',
        'localizacao' => new Coordenadas(-19.6181, -44.0431),
        'raio_km' => 25,
    ]);

    return [$cidade, Local::factory()->for($cidade)->create(['localizacao' => new Coordenadas(-19.6181, -44.0431)])];
}

function eventoEm(Local $local, string $iniciaEm, ?string $terminaEm = null, array $atributos = []): Evento
{
    return Evento::factory()->for($local)->create([
        'cidade_id' => $local->cidade_id,
        'inicia_em' => $iniciaEm,
        'termina_em' => $terminaEm,
        ...$atributos,
    ]);
}

/**
 * @return list<string>
 */
function slugsDaAgenda(array $query = []): array
{
    return test()->getJson(route('api.v1.eventos.index', $query))
        ->assertOk()
        ->json('data.*.slug');
}

it('lista só as cidades ativas', function () {
    Cidade::factory()->create(['slug' => 'ativa']);
    Cidade::factory()->inativa()->create(['slug' => 'inativa']);

    $this->getJson(route('api.v1.cidades.index'))
        ->assertOk()
        ->assertJsonPath('0.slug', 'ativa')
        ->assertJsonCount(1);
});

it('lista os estilos em ordem alfabética', function () {
    Categoria::factory()->create(['nome' => 'Samba', 'slug' => 'samba']);
    Categoria::factory()->create(['nome' => 'Forró', 'slug' => 'forro']);

    $this->getJson(route('api.v1.categorias.index'))
        ->assertOk()
        ->assertJsonPath('*.slug', ['forro', 'samba']);
});

it('libera o PWA no CORS e bloqueia outras origens', function () {
    $this->getJson(route('api.v1.cidades.index'), ['Origin' => 'http://localhost:5176'])
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5176');

    // Com uma origem só, o cabeçalho sempre traz a origem liberada; o navegador recusa as outras.
    expect($this->getJson(route('api.v1.cidades.index'), ['Origin' => 'https://outro-site.com'])
        ->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://outro-site.com');
});

describe('agenda', function () {
    it('abre sem login e mostra só eventos publicados de locais e cidades ativos', function () {
        [, $local] = pedroLeopoldo();
        $publicado = eventoEm($local, '2027-01-14 21:00');
        eventoEm($local, '2027-01-14 21:00', atributos: ['status' => 'rascunho']);
        eventoEm($local, '2027-01-14 21:00', atributos: ['status' => 'cancelado']);
        eventoEm(Local::factory()->trashed()->create(), '2027-01-14 21:00');
        eventoEm(Local::factory()->for(Cidade::factory()->inativa())->create(), '2027-01-14 21:00');

        expect(slugsDaAgenda())->toBe([$publicado->slug]);
    });

    it('mostra em "hoje" os eventos da noite e os que estão acontecendo', function () {
        [, $local] = pedroLeopoldo();
        $acontecendo = eventoEm($local, '2027-01-13 12:00', '2027-01-13 16:00');
        $hojeANoite = eventoEm($local, '2027-01-13 22:00');
        $madrugada = eventoEm($local, '2027-01-14 01:00');
        eventoEm($local, '2027-01-14 21:00');
        eventoEm($local, '2027-01-13 10:00', '2027-01-13 14:00');

        expect(slugsDaAgenda(['periodo' => 'hoje']))
            ->toBe([$acontecendo->slug, $hojeANoite->slug, $madrugada->slug]);
    });

    it('mostra em "fim de semana" de sexta à noite até domingo', function () {
        [, $local] = pedroLeopoldo();
        eventoEm($local, '2027-01-14 21:00'); // quinta
        $sexta = eventoEm($local, '2027-01-15 22:00');
        $domingo = eventoEm($local, '2027-01-17 16:00');
        eventoEm($local, '2027-01-18 20:00'); // segunda

        expect(slugsDaAgenda(['periodo' => 'fim_de_semana']))->toBe([$sexta->slug, $domingo->slug]);
    });

    it('inclui as cidades vizinhas dentro do raio da cidade escolhida', function () {
        [, $local] = pedroLeopoldo();
        $vizinha = Local::factory()->create(['localizacao' => new Coordenadas(-19.6272, -43.8933)]); // Lagoa Santa, ~16 km
        $longe = Local::factory()->create(['localizacao' => new Coordenadas(-20.5, -44.0)]); // ~100 km
        $aqui = eventoEm($local, '2027-01-14 21:00');
        $vizinho = eventoEm($vizinha, '2027-01-14 22:00');
        eventoEm($longe, '2027-01-14 21:00');

        $resposta = $this->getJson(route('api.v1.eventos.index', ['cidade' => 'pedro-leopoldo']))->assertOk();

        expect($resposta->json('data.*.slug'))->toBe([$aqui->slug, $vizinho->slug])
            ->and($resposta->json('data.0.distancia_m'))->toBe(0)
            ->and($resposta->json('data.1.distancia_m'))->toBeGreaterThan(15000)->toBeLessThan(17000);
    });

    it('mostra os eventos da cidade escolhida antes dos das vizinhas', function () {
        [, $local] = pedroLeopoldo();
        $vizinha = Local::factory()->create(['localizacao' => new Coordenadas(-19.6272, -43.8933)]);
        $vizinhoCedo = eventoEm($vizinha, '2027-01-14 19:00');
        $vizinhoEmDestaque = eventoEm($vizinha, '2027-01-14 20:00', atributos: ['destaque_ate' => '2027-01-15 00:00']);
        $aquiTarde = eventoEm($local, '2027-01-14 23:00');
        $aquiEmDestaque = eventoEm($local, '2027-01-14 22:00', atributos: ['destaque_ate' => '2027-01-15 00:00']);

        expect(slugsDaAgenda(['cidade' => 'pedro-leopoldo']))
            ->toBe([$aquiEmDestaque->slug, $aquiTarde->slug, $vizinhoEmDestaque->slug, $vizinhoCedo->slug]);
    });

    it('filtra "perto de mim" pelo raio informado', function () {
        [, $local] = pedroLeopoldo();
        $vizinha = Local::factory()->create(['localizacao' => new Coordenadas(-19.6272, -43.8933)]);
        $perto = eventoEm($local, '2027-01-14 21:00');
        eventoEm($vizinha, '2027-01-14 21:00');

        expect(slugsDaAgenda(['latitude' => -19.6181, 'longitude' => -44.0431, 'raio_km' => 5]))
            ->toBe([$perto->slug]);
    });

    it('filtra por estilo e por eventos gratuitos', function () {
        [, $local] = pedroLeopoldo();
        $pagode = Categoria::factory()->create(['slug' => 'pagode']);
        $gratuitoDePagode = eventoEm($local, '2027-01-14 21:00', atributos: ['preco_tipo' => 'gratuito']);
        $gratuitoDePagode->categorias()->attach($pagode);
        $pagoDePagode = eventoEm($local, '2027-01-14 22:00', atributos: ['preco_tipo' => 'pago']);
        $pagoDePagode->categorias()->attach($pagode);
        eventoEm($local, '2027-01-14 23:00', atributos: ['preco_tipo' => 'gratuito']);

        expect(slugsDaAgenda(['categoria' => 'pagode', 'gratuito' => 1]))->toBe([$gratuitoDePagode->slug]);
    });

    it('mostra os destaques vigentes antes dos demais', function () {
        [, $local] = pedroLeopoldo();
        $cedo = eventoEm($local, '2027-01-14 19:00');
        $destaque = eventoEm($local, '2027-01-14 23:00', atributos: ['destaque_ate' => '2027-01-15 00:00']);
        $destaqueVencido = eventoEm($local, '2027-01-14 20:00', atributos: ['destaque_ate' => '2027-01-12 00:00']);

        expect(slugsDaAgenda())->toBe([$destaque->slug, $cedo->slug, $destaqueVencido->slug]);
    });

    it('retorna 404 para cidade inexistente ou inativa', function () {
        Cidade::factory()->inativa()->create(['slug' => 'inativa']);

        $this->getJson(route('api.v1.eventos.index', ['cidade' => 'inativa']))->assertNotFound();
        $this->getJson(route('api.v1.eventos.index', ['cidade' => 'nao-existe']))->assertNotFound();
    });

    it('retorna 422 para filtros inválidos', function (array $query, string $campo) {
        $this->getJson(route('api.v1.eventos.index', $query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($campo);
    })->with([
        'período desconhecido' => [['periodo' => 'ontem'], 'periodo'],
        'latitude sem longitude' => [['latitude' => -19.6], 'longitude'],
        'raio grande demais' => [['latitude' => -19.6, 'longitude' => -44.0, 'raio_km' => 500], 'raio_km'],
    ]);
});

describe('página do evento', function () {
    it('mostra o evento com local, atrações em ordem e estilos', function () {
        [, $local] = pedroLeopoldo();
        $evento = eventoEm($local, '2027-01-14 21:00', atributos: ['descricao' => 'Pagode até tarde']);
        [$abertura, $principal] = Atracao::factory()->count(2)->create();
        $evento->atracoes()->attach($principal, ['ordem' => 1]);
        $evento->atracoes()->attach($abertura, ['ordem' => 0]);

        $this->getJson(route('api.v1.eventos.show', $evento->slug))
            ->assertOk()
            ->assertJsonPath('evento.slug', $evento->slug)
            ->assertJsonPath('evento.local.slug', $local->slug)
            ->assertJsonPath('evento.inicia_em', '2027-01-14T21:00:00-03:00')
            ->assertJsonPath('descricao', 'Pagode até tarde')
            ->assertJsonPath('atracoes.*.slug', [$abertura->slug, $principal->slug]);
    });

    it('usa a foto do local quando o evento não tem capa', function () {
        $foto = new Imagem('locais/abc', '#336699', 1600, 900, [480, 960, 1600]);
        $local = Local::factory()->create(['capa' => $foto]);
        $semCapa = Evento::factory()->for($local)->create(['cidade_id' => $local->cidade_id]);
        $comCapa = Evento::factory()->for($local)->create([
            'cidade_id' => $local->cidade_id,
            'capa' => new Imagem('eventos/xyz', '#aa0000', 1080, 1350, [480, 960, 1080]),
        ]);

        $this->getJson(route('api.v1.eventos.show', $semCapa->slug))
            ->assertJsonPath('evento.capa.cor', '#336699')
            ->assertJsonPath('evento.capa_do_local', true);

        $base = config('filesystems.disks.public.url');
        $this->getJson(route('api.v1.eventos.show', $comCapa->slug))
            ->assertJsonPath('evento.capa.cor', '#aa0000')
            ->assertJsonPath('evento.capa.largura', 1080)
            ->assertJsonPath('evento.capa.url', "{$base}/eventos/xyz/1080.webp")
            ->assertJsonPath('evento.capa.srcset', "{$base}/eventos/xyz/480.webp 480w, {$base}/eventos/xyz/960.webp 960w, {$base}/eventos/xyz/1080.webp 1080w")
            ->assertJsonPath('evento.capa_do_local', false);
    });

    it('mostra eventos cancelados, para quem confirmou presença ver o aviso', function () {
        $evento = Evento::factory()->cancelado()->create();

        $this->getJson(route('api.v1.eventos.show', $evento->slug))
            ->assertOk()
            ->assertJsonPath('evento.status', 'cancelado');
    });

    it('retorna 404 para rascunhos e eventos inexistentes', function () {
        $rascunho = Evento::factory()->rascunho()->create();

        $this->getJson(route('api.v1.eventos.show', $rascunho->slug))->assertNotFound();
        $this->getJson(route('api.v1.eventos.show', 'nao-existe'))->assertNotFound();
    });

    it('esconde o perfil do público abaixo de 10 presenças', function () {
        $evento = Evento::factory()->create();
        Presenca::factory()->count(9)->for($evento)->create();

        $this->getJson(route('api.v1.eventos.show', $evento->slug))
            ->assertJsonPath('perfil_publico.disponivel', false)
            ->assertJsonPath('perfil_publico.total', 9)
            ->assertJsonPath('perfil_publico.generos', []);
    });

    it('mostra o perfil do público em percentuais a partir de 10 presenças', function () {
        $evento = Evento::factory()->create();
        Presenca::factory()->count(6)->for($evento)->create(['genero' => Genero::Mulher, 'idade' => 22]);
        Presenca::factory()->count(4)->for($evento)->create(['genero' => Genero::Homem, 'idade' => 30]);

        $this->getJson(route('api.v1.eventos.show', $evento->slug))
            ->assertJsonPath('perfil_publico.disponivel', true)
            ->assertJsonPath('perfil_publico.generos.0.percentual', 60)
            ->assertJsonPath('perfil_publico.faixas.*.label', ['18–24', '25–34']);
    });

    it('nunca expõe a idade de quem confirmou', function () {
        $evento = Evento::factory()->create();
        Presenca::factory()->count(10)->for($evento)->create(['idade' => 23]);

        expect($this->getJson(route('api.v1.eventos.show', $evento->slug))->getContent())
            ->not->toContain('"idade"');
    });
});
