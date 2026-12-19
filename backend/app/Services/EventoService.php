<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\EventoFiltrosData;
use App\Data\EventoFormData;
use App\Enums\StatusEvento;
use App\Models\Atracao;
use App\Models\Categoria;
use App\Models\Evento;
use App\Models\Local;
use App\Models\User;
use App\Repositories\Contracts\AtracaoRepositoryInterface;
use App\Repositories\Contracts\CategoriaRepositoryInterface;
use App\Repositories\Contracts\EventoRepositoryInterface;
use App\Repositories\Contracts\LocalRepositoryInterface;
use App\Support\Imagem;
use App\Support\Slug;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Regras de negócio de eventos no painel.
 */
final class EventoService
{
    public const string PASTA_CAPAS = 'eventos';

    /** Dias somados às datas ao duplicar um evento (a mesma festa na semana seguinte). */
    public const int DIAS_AO_DUPLICAR = 7;

    public function __construct(
        private readonly EventoRepositoryInterface $eventoRepository,
        private readonly LocalRepositoryInterface $localRepository,
        private readonly CategoriaRepositoryInterface $categoriaRepository,
        private readonly AtracaoRepositoryInterface $atracaoRepository,
        private readonly ImagemService $imagemService,
        private readonly FuncionamentoService $funcionamentoService,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Evento>
     */
    public function listar(EventoFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->eventoRepository->paginate($filtros, EventoFiltrosData::POR_PAGINA);
    }

    /**
     * Locais para o select do formulário: "Bar do Zé · Pedro Leopoldo".
     *
     * @return list<array{value: string, label: string}>
     */
    public function opcoesDeLocais(): array
    {
        return array_values($this->localRepository->allWithCidade()
            ->map(fn (Local $local): array => [
                'value' => (string) $local->id,
                'label' => "{$local->nome} · {$local->cidade->nome}",
            ])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function opcoesDeCategorias(): array
    {
        return array_values($this->categoriaRepository->allOrderedByName()
            ->map(fn (Categoria $categoria): array => ['value' => (string) $categoria->id, 'label' => $categoria->nome])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function opcoesDeAtracoes(): array
    {
        return array_values($this->atracaoRepository->allOrderedByName()
            ->map(fn (Atracao $atracao): array => ['value' => (string) $atracao->id, 'label' => $atracao->nome])
            ->all());
    }

    public function criar(EventoFormData $dados, User $criador, ?UploadedFile $capa = null, ?Imagem $capaCopiada = null): Evento
    {
        return $this->imagemService->aplicar($capaCopiada, $capa, false, self::PASTA_CAPAS, fn (?Imagem $imagem): Evento => DB::transaction(function () use ($dados, $criador, $imagem): Evento {
            $local = $this->localRepository->findOrFail($dados->local_id);
            $evento = $this->eventoRepository->create([
                ...$dados->toModelAttributes(),
                'capa' => $imagem,
                'cidade_id' => $local->cidade_id,
                'slug' => $this->slugUnico($dados),
                'publicado_em' => $dados->status === StatusEvento::Publicado ? now() : null,
                'criado_por' => $criador->id,
            ]);

            $this->eventoRepository->syncCategorias($evento, $dados->categoria_ids);
            $this->eventoRepository->syncAtracoes($evento, $dados->atracao_ids);
            $this->funcionamentoService->sincronizar($local);

            return $evento;
        }));
    }

    /**
     * A cidade acompanha o local. O slug fica estável para não quebrar links já compartilhados.
     */
    public function atualizar(Evento $evento, EventoFormData $dados, ?UploadedFile $capa = null, bool $removerCapa = false): Evento
    {
        return $this->imagemService->aplicar($evento->capa, $capa, $removerCapa, self::PASTA_CAPAS, fn (?Imagem $imagem): Evento => DB::transaction(function () use ($evento, $dados, $imagem): Evento {
            $publicadoAgora = $dados->status === StatusEvento::Publicado && $evento->publicado_em === null;
            $localAnterior = $evento->local_id;
            $local = $this->localRepository->findOrFail($dados->local_id);

            $this->eventoRepository->update($evento, [
                ...$dados->toModelAttributes(),
                'capa' => $imagem,
                'cidade_id' => $local->cidade_id,
                ...($publicadoAgora ? ['publicado_em' => now()] : []),
            ]);

            $this->eventoRepository->syncCategorias($evento, $dados->categoria_ids);
            $this->eventoRepository->syncAtracoes($evento, $dados->atracao_ids);
            $this->funcionamentoService->sincronizar($local);

            $anterior = $localAnterior !== $local->id ? $this->localRepository->findWithTrashed($localAnterior) : null;

            if ($anterior !== null) {
                $this->funcionamentoService->sincronizar($anterior);
            }

            return $evento;
        }));
    }

    /**
     * Cria uma cópia em rascunho uma semana depois, com as mesmas atrações e categorias,
     * para agilizar o cadastro de eventos que se repetem. Contadores e destaque não são copiados.
     * Espera as relações `categorias` e `atracoes` carregadas.
     */
    public function duplicar(Evento $original, User $criador): Evento
    {
        $dados = EventoFormData::fromModel($original);
        $iniciaEm = $original->inicia_em->addDays(self::DIAS_AO_DUPLICAR);

        return $this->criar(new EventoFormData(
            local_id: $dados->local_id,
            titulo: $dados->titulo,
            descricao: $dados->descricao,
            inicia_em: $iniciaEm->format(EventoFormData::FORMATO_DATA),
            termina_em: $original->termina_em?->addDays(self::DIAS_AO_DUPLICAR)->format(EventoFormData::FORMATO_DATA),
            preco_tipo: $dados->preco_tipo,
            preco_min: $dados->preco_min,
            preco_max: $dados->preco_max,
            link_ingresso: null,
            status: StatusEvento::Rascunho,
            fonte: $dados->fonte,
            fonte_url: null,
            categoria_ids: $dados->categoria_ids,
            atracao_ids: $dados->atracao_ids,
        ), $criador, capaCopiada: $original->capa !== null ? $this->imagemService->copiar($original->capa, self::PASTA_CAPAS) : null);
    }

    /**
     * Sem o evento, a noite de funcionamento do local volta para aquele horário.
     */
    public function excluir(Evento $evento): void
    {
        DB::transaction(function () use ($evento): void {
            $this->eventoRepository->delete($evento);
            $local = $this->localRepository->findWithTrashed($evento->local_id);

            if ($local !== null) {
                $this->funcionamentoService->sincronizar($local);
            }
        });
    }

    /**
     * Slug com o título e a data, para o link compartilhado ficar legível: "sextou-20-12".
     */
    private function slugUnico(EventoFormData $dados): string
    {
        $data = substr($dados->inicia_em, 8, 2).'-'.substr($dados->inicia_em, 5, 2);

        return Slug::unico(
            "{$dados->titulo} {$data}",
            fn (string $slug): bool => $this->eventoRepository->slugExists($slug),
        );
    }
}
