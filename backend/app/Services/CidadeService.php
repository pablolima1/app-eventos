<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\CidadeFormData;
use App\Models\Cidade;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Cidades atendidas pelo app (regra 1 do plano: o app nasce preparado para várias cidades).
 */
final class CidadeService
{
    public function __construct(
        private readonly CidadeRepositoryInterface $cidadeRepository,
    ) {}

    /**
     * @return Collection<int, Cidade>
     */
    public function listar(): Collection
    {
        return $this->cidadeRepository->allWithCounts();
    }

    public function criar(CidadeFormData $dados): Cidade
    {
        return $this->cidadeRepository->create([
            ...$dados->toModelAttributes(),
            'slug' => Slug::unico($dados->nome, fn (string $slug): bool => $this->cidadeRepository->slugExists($slug)),
        ]);
    }

    /**
     * O slug não muda: ele está nos filtros salvos do app e no perfil das pessoas.
     */
    public function atualizar(Cidade $cidade, CidadeFormData $dados): Cidade
    {
        return $this->cidadeRepository->update($cidade, $dados->toModelAttributes());
    }

    /**
     * @throws ValidationException quando a cidade já tem locais
     */
    public function excluir(Cidade $cidade): void
    {
        if ($this->cidadeRepository->hasLocais($cidade)) {
            throw ValidationException::withMessages([
                'cidade' => 'Esta cidade tem locais cadastrados. Desative a cidade em vez de excluir.',
            ]);
        }

        $this->cidadeRepository->delete($cidade);
    }
}
