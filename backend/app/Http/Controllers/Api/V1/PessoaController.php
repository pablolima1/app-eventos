<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\ConviteData;
use App\Data\PessoaData;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SocialService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * Outras pessoas: perfil, seguir e bloquear. Também as listas "seguindo", "seguidores" e "bloqueados" de quem está logado.
 */
final class PessoaController extends Controller
{
    public function __construct(
        private readonly SocialService $socialService,
    ) {}

    public function show(#[CurrentUser] User $user, string $publicId): PessoaData
    {
        return $this->socialService->perfil($user, $publicId);
    }

    public function seguir(#[CurrentUser] User $user, string $publicId): PessoaData
    {
        return $this->socialService->seguir($user, $publicId);
    }

    public function deixarDeSeguir(#[CurrentUser] User $user, string $publicId): Response
    {
        $this->socialService->deixarDeSeguir($user, $publicId);

        return response()->noContent();
    }

    public function bloquear(#[CurrentUser] User $user, string $publicId): Response
    {
        $this->socialService->bloquear($user, $publicId);

        return response()->noContent();
    }

    public function desbloquear(#[CurrentUser] User $user, string $publicId): Response
    {
        $this->socialService->desbloquear($user, $publicId);

        return response()->noContent();
    }

    /**
     * @return PaginatedDataCollection<int, PessoaData>
     */
    public function seguindo(#[CurrentUser] User $user): PaginatedDataCollection
    {
        return PessoaData::collect($this->socialService->seguindo($user), PaginatedDataCollection::class);
    }

    /**
     * @return PaginatedDataCollection<int, PessoaData>
     */
    public function seguidores(#[CurrentUser] User $user): PaginatedDataCollection
    {
        return PessoaData::collect($this->socialService->seguidores($user), PaginatedDataCollection::class);
    }

    /**
     * Página do link de convite: aberta, para quem ainda não tem conta saber quem chamou.
     */
    public function convite(string $publicId): ConviteData
    {
        return $this->socialService->convite($publicId);
    }

    /**
     * @return PaginatedDataCollection<int, PessoaData>
     */
    public function bloqueados(#[CurrentUser] User $user): PaginatedDataCollection
    {
        return PessoaData::collect($this->socialService->bloqueados($user), PaginatedDataCollection::class);
    }
}
