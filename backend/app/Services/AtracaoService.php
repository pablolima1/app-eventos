<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\AtracaoFiltrosData;
use App\Data\AtracaoFormData;
use App\Models\Atracao;
use App\Repositories\Contracts\AtracaoRepositoryInterface;
use App\Support\Slug;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Regras de negócio de atrações (bandas, DJs, artistas).
 */
final class AtracaoService
{
    public function __construct(
        private readonly AtracaoRepositoryInterface $atracaoRepository,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Atracao>
     */
    public function listar(AtracaoFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->atracaoRepository->paginate($filtros, AtracaoFiltrosData::POR_PAGINA);
    }

    public function criar(AtracaoFormData $dados): Atracao
    {
        return $this->atracaoRepository->create([
            ...$dados->toModelAttributes(),
            'slug' => Slug::unico($dados->nome, fn (string $slug): bool => $this->atracaoRepository->slugExists($slug)),
        ]);
    }

    /**
     * O slug fica estável para não quebrar links já compartilhados.
     */
    public function atualizar(Atracao $atracao, AtracaoFormData $dados): Atracao
    {
        return $this->atracaoRepository->update($atracao, $dados->toModelAttributes());
    }

    /**
     * Soft delete: a atração some dos eventos, mas o histórico fica no banco.
     */
    public function excluir(Atracao $atracao): void
    {
        $this->atracaoRepository->delete($atracao);
    }
}
