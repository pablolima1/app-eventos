<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\EventoFormData;
use App\Data\SugestaoEventoFormData;
use App\Data\SugestaoFiltrosData;
use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Enums\StatusSugestao;
use App\Models\Evento;
use App\Models\SugestaoEvento;
use App\Models\User;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use App\Repositories\Contracts\LocalRepositoryInterface;
use App\Repositories\Contracts\SugestaoEventoRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Divulgue seu evento": recebe sugestões do app e as transforma em eventos depois da revisão da equipe.
 */
final class SugestaoEventoService
{
    public function __construct(
        private readonly SugestaoEventoRepositoryInterface $sugestaoRepository,
        private readonly CidadeRepositoryInterface $cidadeRepository,
        private readonly LocalRepositoryInterface $localRepository,
        private readonly EventoService $eventoService,
    ) {}

    public function enviar(SugestaoEventoFormData $dados, ?User $remetente): SugestaoEvento
    {
        $cidade = $this->cidadeRepository->findActiveBySlug($dados->cidade)
            ?? throw ValidationException::withMessages(['cidade' => 'Escolha uma das cidades do app.']);

        return $this->sugestaoRepository->create([
            'cidade_id' => $cidade->id,
            'local_nome' => $dados->local_nome,
            'titulo' => $dados->titulo,
            'descricao' => $dados->descricao,
            'inicia_em' => CarbonImmutable::createFromFormat(EventoFormData::FORMATO_DATA, $dados->inicia_em),
            'termina_em' => $dados->termina_em !== null
                ? CarbonImmutable::createFromFormat(EventoFormData::FORMATO_DATA, $dados->termina_em)
                : null,
            'preco_tipo' => $dados->preco_tipo,
            'preco_min' => $dados->preco_tipo === PrecoTipo::Pago ? $dados->preco_min : null,
            'link' => $dados->link,
            'relacao' => $dados->relacao,
            'contato_nome' => $dados->contato_nome,
            'contato_telefone' => $dados->contato_telefone,
            'enviada_por' => $remetente?->id,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, SugestaoEvento>
     */
    public function listar(SugestaoFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->sugestaoRepository->paginate($filtros, SugestaoFiltrosData::POR_PAGINA);
    }

    public function carregar(SugestaoEvento $sugestao): SugestaoEvento
    {
        return $this->sugestaoRepository->loadForReview($sugestao);
    }

    /**
     * Sugestão a aprovar pelo cadastro de eventos. Null se não existe ou já foi analisada.
     */
    public function pendente(int $id): ?SugestaoEvento
    {
        $sugestao = $this->sugestaoRepository->findPending($id);

        return $sugestao !== null ? $this->sugestaoRepository->loadForReview($sugestao) : null;
    }

    public function contarPendentes(): int
    {
        return $this->sugestaoRepository->countPending();
    }

    /**
     * Formulário de evento já preenchido com a sugestão. O local vem marcado quando já existe um com o mesmo
     * nome na cidade; senão, fica em branco para a equipe escolher ou cadastrar.
     */
    public function formularioDoEvento(SugestaoEvento $sugestao): EventoFormData
    {
        $local = $this->localRepository->findByNameInCity($sugestao->cidade_id, $sugestao->local_nome);

        return new EventoFormData(
            local_id: $local->id ?? 0,
            titulo: $sugestao->titulo,
            descricao: $sugestao->descricao,
            inicia_em: $sugestao->inicia_em->format(EventoFormData::FORMATO_DATA),
            termina_em: $sugestao->termina_em?->format(EventoFormData::FORMATO_DATA),
            preco_tipo: $sugestao->preco_tipo,
            preco_min: $sugestao->preco_min,
            preco_max: null,
            link_ingresso: null,
            status: StatusEvento::Publicado,
            fonte: FonteEvento::Parceiro,
            fonte_url: $sugestao->link,
            categoria_ids: [],
            atracao_ids: [],
        );
    }

    /**
     * Cria o evento revisado pela equipe e marca a sugestão como aprovada, ligada a ele.
     */
    public function aprovar(int $sugestaoId, EventoFormData $dados, User $analista, ?UploadedFile $capa): Evento
    {
        return DB::transaction(function () use ($sugestaoId, $dados, $analista, $capa): Evento {
            $sugestao = $this->pendenteOuFalha($sugestaoId);
            $evento = $this->eventoService->criar($dados, $analista, $capa);

            $this->sugestaoRepository->update($sugestao, [
                'status' => StatusSugestao::Aprovada,
                'evento_id' => $evento->id,
                'analisada_por' => $analista->id,
                'analisada_em' => now(),
            ]);

            return $evento;
        });
    }

    public function recusar(SugestaoEvento $sugestao, string $motivo, User $analista): void
    {
        DB::transaction(function () use ($sugestao, $motivo, $analista): void {
            $this->sugestaoRepository->update($this->pendenteOuFalha($sugestao->id), [
                'status' => StatusSugestao::Recusada,
                'motivo_recusa' => $motivo,
                'analisada_por' => $analista->id,
                'analisada_em' => now(),
            ]);
        });
    }

    private function pendenteOuFalha(int $sugestaoId): SugestaoEvento
    {
        return $this->sugestaoRepository->findPendingForUpdate($sugestaoId)
            ?? throw ValidationException::withMessages(['sugestao' => 'Esta sugestão já foi analisada por outra pessoa da equipe.']);
    }
}
