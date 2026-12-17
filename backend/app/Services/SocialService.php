<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ConviteData;
use App\Data\PessoaData;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seguir e bloquear pessoas. Regras em docs/MODELAGEM.md (bloqueios e "Quem pode ver uma presença aberta"):
 * seguir alguém deixa essa pessoa ver suas presenças "quem eu sigo"; o bloqueio vale nos dois sentidos.
 */
final class SocialService
{
    public const int POR_PAGINA = 30;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Perfil de outra pessoa. Com bloqueio entre os dois, a pessoa "não existe" para o visitante.
     *
     * @throws ModelNotFoundException
     */
    public function perfil(User $visitante, string $publicId): PessoaData
    {
        $pessoa = $this->outraPessoa($visitante, $publicId);

        return PessoaData::comRelacao(
            $pessoa,
            voceSegue: $this->userRepository->follows($visitante, $pessoa),
            segueVoce: $this->userRepository->follows($pessoa, $visitante),
        );
    }

    /**
     * @throws ModelNotFoundException
     */
    public function seguir(User $visitante, string $publicId): PessoaData
    {
        $pessoa = $this->outraPessoa($visitante, $publicId);
        $this->userRepository->follow($visitante, $pessoa);

        return PessoaData::comRelacao($pessoa, voceSegue: true, segueVoce: $this->userRepository->follows($pessoa, $visitante));
    }

    public function deixarDeSeguir(User $visitante, string $publicId): void
    {
        $pessoa = $this->userRepository->findActiveByPublicId($publicId);

        if ($pessoa !== null) {
            $this->userRepository->unfollow($visitante, $pessoa);
        }
    }

    /**
     * Bloqueia mesmo quem já bloqueou o visitante (sem revelar isso) e desfaz o "seguir" dos dois lados.
     *
     * @throws ModelNotFoundException|ValidationException
     */
    public function bloquear(User $visitante, string $publicId): void
    {
        $pessoa = $this->userRepository->findActiveByPublicId($publicId)
            ?? throw (new ModelNotFoundException)->setModel(User::class);

        $this->garantirOutraPessoa($visitante, $pessoa);

        DB::transaction(fn () => $this->userRepository->block($visitante, $pessoa));
    }

    public function desbloquear(User $visitante, string $publicId): void
    {
        $pessoa = $this->userRepository->findActiveByPublicId($publicId);

        if ($pessoa !== null) {
            $this->userRepository->unblock($visitante, $pessoa);
        }
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function seguindo(User $user): LengthAwarePaginator
    {
        return $this->userRepository->paginateFollowing($user, self::POR_PAGINA);
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function seguidores(User $user): LengthAwarePaginator
    {
        return $this->userRepository->paginateFollowers($user, self::POR_PAGINA);
    }

    /**
     * Quem mandou o link de convite, visto por quem ainda pode não ter conta: só o primeiro nome e a foto.
     *
     * @throws ModelNotFoundException
     */
    public function convite(string $publicId): ConviteData
    {
        $pessoa = $this->userRepository->findActiveByPublicId($publicId)
            ?? throw (new ModelNotFoundException)->setModel(User::class);

        return ConviteData::fromModel($pessoa);
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function bloqueados(User $user): LengthAwarePaginator
    {
        return $this->userRepository->paginateBlocked($user, self::POR_PAGINA);
    }

    /**
     * @throws ModelNotFoundException|ValidationException
     */
    private function outraPessoa(User $visitante, string $publicId): User
    {
        $pessoa = $this->userRepository->findActiveByPublicId($publicId);

        if ($pessoa === null || $this->userRepository->isBlockedBetween($visitante, $pessoa)) {
            throw (new ModelNotFoundException)->setModel(User::class);
        }

        $this->garantirOutraPessoa($visitante, $pessoa);

        return $pessoa;
    }

    /**
     * @throws ValidationException
     */
    private function garantirOutraPessoa(User $visitante, User $pessoa): void
    {
        if ($pessoa->is($visitante)) {
            throw ValidationException::withMessages(['pessoa' => 'Essa é a sua conta.']);
        }
    }
}
