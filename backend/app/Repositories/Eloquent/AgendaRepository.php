<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Data\AgendaFiltrosData;
use App\Enums\PeriodoAgenda;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Contracts\AgendaRepositoryInterface;
use App\Support\Coordenadas;
use App\Support\JanelaAgenda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Facades\DB;

final class AgendaRepository implements AgendaRepositoryInterface
{
    public function paginate(
        AgendaFiltrosData $filtros,
        JanelaAgenda $janela,
        ?Coordenadas $centro,
        int $raioKm,
        ?int $cidadeId,
        int $perPage,
        ?User $visitante = null,
    ): Paginator {
        $duracaoPadrao = config()->integer('eventos.duracao_padrao_horas');
        $horaVirada = config()->integer('eventos.hora_virada_do_dia');
        // Em "hoje", os locais abertos ficam na faixa "Abertos agora"; nos outros períodos, entram na lista.
        $soComAtracao = $filtros->com_atracao || $filtros->periodo === PeriodoAgenda::Hoje;
        $funcionamento = TipoEvento::Funcionamento->value;

        return Evento::query()
            ->select('eventos.*')
            ->join('locais', 'locais.id', '=', 'eventos.local_id')
            ->join('cidades', 'cidades.id', '=', 'eventos.cidade_id')
            ->whereNull('locais.deleted_at')
            ->where('cidades.ativa', true)
            ->where('eventos.status', StatusEvento::Publicado)
            ->when($soComAtracao, fn (Builder $query) => $query->where('eventos.tipo', TipoEvento::Especial))
            ->when($janela->fim, fn (Builder $query, $fim) => $query->where('eventos.inicia_em', '<', $fim))
            ->whereRaw(
                'COALESCE(eventos.termina_em, DATE_ADD(eventos.inicia_em, INTERVAL ? HOUR)) >= ?',
                [$duracaoPadrao, $janela->inicio],
            )
            ->when($centro, function (Builder $query, Coordenadas $centro) use ($raioKm): void {
                $ponto = sprintf('POINT(%F %F)', $centro->latitude, $centro->longitude);
                $distancia = 'ST_Distance_Sphere(locais.localizacao, ST_GeomFromText(?, 4326))';

                $query->selectRaw("{$distancia} as distancia_m", [$ponto])
                    ->whereRaw("{$distancia} <= ?", [$ponto, $raioKm * 1000]);
            })
            ->when($filtros->categoria, fn (Builder $query, string $slug) => $query
                ->whereHas('categorias', fn (Builder $query) => $query->where('slug', $slug)))
            ->when($filtros->gratuito, fn (Builder $query) => $query->where('eventos.preco_tipo', PrecoTipo::Gratuito))
            ->when($visitante, fn (Builder $query, User $visitante) => $query->selectSub(
                Presenca::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('presencas.evento_id', 'eventos.id')
                    ->deAmigosQueVao($visitante),
                'amigos_vao',
            ))
            ->with(['local.cidade', 'categorias'])
            ->when($cidadeId, fn (Builder $query, int $id) => $query->orderByRaw('locais.cidade_id = ? DESC', [$id]))
            ->orderByRaw('(eventos.destaque_ate IS NOT NULL AND eventos.destaque_ate >= ?) DESC', [now()])
            // Por dia da agenda (antes da virada ainda é o dia anterior); em cada dia, os eventos com
            // atração primeiro e depois os locais abertos; em cada grupo, onde os amigos vão (com
            // login); depois os com atração por hora e os locais abertos pelos mais confirmados.
            ->orderByRaw('DATE(DATE_SUB(eventos.inicia_em, INTERVAL ? HOUR))', [$horaVirada])
            ->orderByRaw('eventos.tipo = ?', [$funcionamento])
            ->when($visitante, fn (Builder $query) => $query->orderByDesc('amigos_vao'))
            ->orderByRaw('CASE WHEN eventos.tipo = ? THEN eventos.total_vou ELSE 0 END DESC', [$funcionamento])
            ->orderBy('eventos.inicia_em')
            ->orderBy('eventos.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function locaisComHorario(?Coordenadas $centro, int $raioKm): Collection
    {
        $ontem = now()->subDay()->toDateString();

        return Local::query()
            ->select('locais.*')
            ->join('cidades', 'cidades.id', '=', 'locais.cidade_id')
            ->where('cidades.ativa', true)
            ->where(fn (Builder $query) => $query
                ->whereHas('horarios')
                ->orWhereHas('excecoes', fn (Builder $query) => $query->whereNotNull('abre')->where('data', '>=', $ontem)))
            ->when($centro, function (Builder $query, Coordenadas $centro) use ($raioKm): void {
                $ponto = sprintf('POINT(%F %F)', $centro->latitude, $centro->longitude);
                $distancia = 'ST_Distance_Sphere(locais.localizacao, ST_GeomFromText(?, 4326))';

                $query->selectRaw("{$distancia} as distancia_m", [$ponto])
                    ->whereRaw("{$distancia} <= ?", [$ponto, $raioKm * 1000]);
            })
            ->with(['cidade', 'horarios', 'excecoes' => fn (HasMany $query) => $query->where('data', '>=', $ontem)])
            ->orderBy('locais.nome')
            ->get();
    }

    public function eventosDaNoitePorLocal(array $localIds, JanelaAgenda $janela): array
    {
        if ($localIds === []) {
            return [];
        }

        $duracaoPadrao = config()->integer('eventos.duracao_padrao_horas');
        $eventos = Evento::query()
            ->whereIn('local_id', $localIds)
            ->where('status', StatusEvento::Publicado)
            ->when($janela->fim, fn (Builder $query, $fim) => $query->where('inicia_em', '<', $fim))
            ->whereRaw('COALESCE(termina_em, DATE_ADD(inicia_em, INTERVAL ? HOUR)) >= ?', [$duracaoPadrao, $janela->inicio])
            ->with(['local.cidade', 'categorias'])
            ->orderBy('inicia_em')
            ->orderBy('id')
            ->get();

        $porLocal = [];

        foreach ($eventos as $evento) {
            $porLocal[$evento->local_id][] = $evento;
        }

        return $porLocal;
    }

    public function findVisivelBySlug(string $slug): ?Evento
    {
        return Evento::query()
            ->where('slug', $slug)
            ->whereIn('status', [StatusEvento::Publicado, StatusEvento::Cancelado])
            ->whereHas('local')
            ->with(['local.cidade', 'local.horarios', 'categorias', 'atracoes'])
            ->first();
    }

    public function contagemDoPublico(Evento $evento): array
    {
        $base = DB::table('presencas')->where('evento_id', $evento->id);
        $generos = [];
        $idades = [];

        foreach ((clone $base)->selectRaw('genero, count(*) as total')->groupBy('genero')->get() as $linha) {
            if (is_string($linha->genero) && is_numeric($linha->total)) {
                $generos[$linha->genero] = (int) $linha->total;
            }
        }

        foreach ((clone $base)->selectRaw('idade, count(*) as total')->groupBy('idade')->get() as $linha) {
            if (is_numeric($linha->idade) && is_numeric($linha->total)) {
                $idades[(int) $linha->idade] = (int) $linha->total;
            }
        }

        return ['generos' => $generos, 'idades' => $idades];
    }
}
