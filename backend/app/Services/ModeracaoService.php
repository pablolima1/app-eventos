<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\DenunciaFiltrosData;
use App\Data\ModeracaoFormData;
use App\Enums\StatusDenuncia;
use App\Enums\StatusEvento;
use App\Enums\StatusUsuario;
use App\Enums\TipoAcaoModeracao;
use App\Models\AcaoModeracao;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use App\Repositories\Contracts\DenunciaRepositoryInterface;
use App\Repositories\Contracts\EventoRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fila de denúncias do painel e as decisões da moderação. Toda punição fica em acoes_moderacao
 * (trilha de auditoria, ver docs/MODELAGEM.md).
 */
final class ModeracaoService
{
    public function __construct(
        private readonly DenunciaRepositoryInterface $denunciaRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly EventoRepositoryInterface $eventoRepository,
        private readonly PerfilService $perfilService,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Denuncia>
     */
    public function listar(DenunciaFiltrosData $filtros): LengthAwarePaginator
    {
        return $this->denunciaRepository->paginate($filtros, DenunciaFiltrosData::POR_PAGINA);
    }

    public function carregar(Denuncia $denuncia): Denuncia
    {
        return $this->denunciaRepository->loadForReview($denuncia);
    }

    /**
     * @return Collection<int, Denuncia>
     */
    public function outrasDenuncias(Denuncia $denuncia): Collection
    {
        return $this->denunciaRepository->otherForSameTarget($denuncia);
    }

    /**
     * @return Collection<int, AcaoModeracao>
     */
    public function historico(Denuncia $denuncia): Collection
    {
        return $this->denunciaRepository->historyForTarget($denuncia);
    }

    /**
     * Aplica a decisão e encerra esta denúncia e as demais pendentes sobre o mesmo alvo.
     *
     * @throws ValidationException quando a denúncia já foi encerrada ou a ação não cabe neste alvo
     */
    public function resolver(Denuncia $denuncia, User $moderador, ModeracaoFormData $dados): void
    {
        $this->garantirPendente($denuncia);
        $alvo = $this->carregar($denuncia)->denunciavel;

        if ($dados->acao !== null) {
            $this->garantirAcaoPossivel($dados->acao, $alvo);
        }

        DB::transaction(function () use ($denuncia, $moderador, $dados, $alvo): void {
            if ($dados->acao !== null && ($alvo instanceof User || $alvo instanceof Evento)) {
                $this->aplicar($dados, $alvo);

                $this->denunciaRepository->createAction([
                    'moderador_id' => $moderador->id,
                    'user_id' => $alvo instanceof User ? $alvo->id : null,
                    'denuncia_id' => $denuncia->id,
                    'acao' => $dados->acao,
                    'motivo' => $dados->motivo,
                ]);
            }

            $this->denunciaRepository->closePendingForTarget($denuncia, StatusDenuncia::Resolvida, $moderador);
        });
    }

    /**
     * A denúncia não procede. Só esta é descartada: as outras sobre o mesmo alvo seguem na fila.
     *
     * @throws ValidationException
     */
    public function descartar(Denuncia $denuncia, User $moderador): void
    {
        $this->garantirPendente($denuncia);
        $this->denunciaRepository->close($denuncia, StatusDenuncia::Descartada, $moderador);
    }

    /**
     * Desfaz suspensão ou banimento da pessoa denunciada.
     *
     * @throws ValidationException
     */
    public function reativar(Denuncia $denuncia, User $moderador, string $motivo): void
    {
        $alvo = $this->carregar($denuncia)->denunciavel;

        if (! $alvo instanceof User || $alvo->status === StatusUsuario::Ativo) {
            throw ValidationException::withMessages(['motivo' => 'Esta conta já está ativa.']);
        }

        DB::transaction(function () use ($alvo, $denuncia, $moderador, $motivo): void {
            $this->userRepository->forceUpdate($alvo, ['status' => StatusUsuario::Ativo, 'suspenso_ate' => null]);
            $this->denunciaRepository->createAction([
                'moderador_id' => $moderador->id,
                'user_id' => $alvo->id,
                'denuncia_id' => $denuncia->id,
                'acao' => TipoAcaoModeracao::Reativacao,
                'motivo' => $motivo,
            ]);
        });
    }

    private function aplicar(ModeracaoFormData $dados, User|Evento $alvo): void
    {
        match ($dados->acao) {
            TipoAcaoModeracao::Suspensao => $this->suspender($alvo, $dados->dias ?? 7),
            TipoAcaoModeracao::Banimento => $this->banir($alvo),
            TipoAcaoModeracao::RemocaoConteudo => $this->removerConteudo($alvo),
            default => null,
        };
    }

    private function suspender(User|Evento $alvo, int $dias): void
    {
        if ($alvo instanceof User) {
            $this->userRepository->forceUpdate($alvo, ['status' => StatusUsuario::Suspenso, 'suspenso_ate' => now()->addDays($dias)]);
            $this->userRepository->revokeAllTokens($alvo);
        }
    }

    private function banir(User|Evento $alvo): void
    {
        if ($alvo instanceof User) {
            $this->userRepository->forceUpdate($alvo, ['status' => StatusUsuario::Banido, 'suspenso_ate' => null]);
            $this->userRepository->revokeAllTokens($alvo);
        }
    }

    /**
     * Pessoa: apaga bio, Instagram e foto (o nome fica, para o histórico). Evento: sai da agenda (volta a rascunho).
     */
    private function removerConteudo(User|Evento $alvo): void
    {
        if ($alvo instanceof Evento) {
            $this->eventoRepository->update($alvo, ['status' => StatusEvento::Rascunho]);

            return;
        }

        $avatar = $alvo->avatar_path;

        $this->userRepository->forceUpdate($alvo, ['bio' => null, 'instagram' => null, 'avatar_path' => null]);
        DB::afterCommit(fn () => $this->perfilService->apagarArquivo($avatar));
    }

    /**
     * @throws ValidationException
     */
    private function garantirPendente(Denuncia $denuncia): void
    {
        if (! $denuncia->status->pendente()) {
            throw ValidationException::withMessages(['acao' => 'Esta denúncia já foi encerrada.']);
        }
    }

    /**
     * @throws ValidationException
     */
    private function garantirAcaoPossivel(TipoAcaoModeracao $acao, mixed $alvo): void
    {
        $erro = match (true) {
            $alvo === null => 'O alvo foi excluído: só dá para encerrar a denúncia sem ação.',
            $acao === TipoAcaoModeracao::Reativacao => 'Para reativar, use "Reativar conta".',
            $alvo instanceof Evento && $acao !== TipoAcaoModeracao::RemocaoConteudo => 'Em eventos, a única ação é tirar o evento da agenda.',
            $alvo instanceof User && $alvo->papel->acessaPainel() && $acao !== TipoAcaoModeracao::Advertencia => 'Contas da equipe não podem ser suspensas, banidas ou editadas por aqui.',
            default => null,
        };

        if ($erro !== null) {
            throw ValidationException::withMessages(['acao' => $erro]);
        }
    }
}
