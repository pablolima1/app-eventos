<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\LocalFiltrosData;
use App\Data\LocalFormData;
use App\Models\Cidade;
use App\Models\Local;
use App\Repositories\Contracts\CidadeRepositoryInterface;
use App\Repositories\Contracts\LocalRepositoryInterface;
use App\Support\Imagem;
use App\Support\Slug;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regras de negócio de locais.
 */
final class LocalService
{
    public const string PASTA_CAPAS = 'locais';

    public function __construct(
        private readonly LocalRepositoryInterface $localRepository,
        private readonly CidadeRepositoryInterface $cidadeRepository,
        private readonly ImagemService $imagemService,
        private readonly FuncionamentoService $funcionamentoService,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Local>
     */
    public function listar(LocalFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->localRepository->paginate($filtros, LocalFiltrosData::POR_PAGINA);
    }

    /**
     * Cidades para selects.
     *
     * @return list<array{value: string, label: string}>
     */
    public function opcoesDeCidades(): array
    {
        return array_values($this->cidadeRepository->allOrderedByName()
            ->map(fn (Cidade $cidade): array => ['value' => (string) $cidade->id, 'label' => $cidade->nome])
            ->all());
    }

    public function criar(LocalFormData $dados, ?UploadedFile $capa = null): Local
    {
        return $this->imagemService->aplicar(null, $capa, false, self::PASTA_CAPAS, fn (?Imagem $imagem): Local => DB::transaction(function () use ($dados, $imagem): Local {
            $local = $this->localRepository->create([
                ...$dados->toModelAttributes(),
                'capa' => $imagem,
                'slug' => $this->slugUnico($dados->cidade_id, $dados->nome),
            ]);
            $this->localRepository->replaceHorarios($local, $dados->horarios);
            $this->localRepository->replaceExcecoes($local, $dados->excecoes, CarbonImmutable::today());
            $this->funcionamentoService->sincronizar($local);

            return $local;
        }));
    }

    /**
     * O slug fica estável para não quebrar links já compartilhados, exceto se o local mudar de cidade
     * e o slug já existir lá.
     */
    public function atualizar(Local $local, LocalFormData $dados, ?UploadedFile $capa = null, bool $removerCapa = false): Local
    {
        $atributos = $dados->toModelAttributes();

        if ($dados->cidade_id !== $local->cidade_id
            && $this->localRepository->slugExists($dados->cidade_id, $local->slug, $local->id)) {
            $atributos['slug'] = $this->slugUnico($dados->cidade_id, $dados->nome, $local->id);
        }

        return $this->imagemService->aplicar($local->capa, $capa, $removerCapa, self::PASTA_CAPAS, fn (?Imagem $imagem): Local => DB::transaction(function () use ($local, $atributos, $imagem, $dados): Local {
            $local = $this->localRepository->update($local, [...$atributos, 'capa' => $imagem]);
            $this->localRepository->replaceHorarios($local, $dados->horarios);
            $this->localRepository->replaceExcecoes($local, $dados->excecoes, CarbonImmutable::today());
            $this->funcionamentoService->sincronizar($local);

            return $local;
        }));
    }

    /**
     * As noites de funcionamento saem junto (ou ficam canceladas, se alguém já confirmou presença).
     *
     * @throws ValidationException quando o local tem eventos publicados ainda por acontecer
     */
    public function excluir(Local $local): void
    {
        if ($this->localRepository->hasUpcomingEvents($local)) {
            throw ValidationException::withMessages([
                'local' => 'Este local tem eventos publicados por acontecer. Cancele ou mova os eventos antes de excluir.',
            ]);
        }

        DB::transaction(function () use ($local): void {
            $this->localRepository->delete($local);
            $this->funcionamentoService->sincronizar($local);
        });
    }

    private function slugUnico(int $cidadeId, string $nome, ?int $ignorarId = null): string
    {
        return Slug::unico(
            $nome,
            fn (string $slug): bool => $this->localRepository->slugExists($cidadeId, $slug, $ignorarId),
        );
    }
}
