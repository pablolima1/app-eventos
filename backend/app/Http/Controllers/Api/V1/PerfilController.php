<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\PerfilData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FotoPerfilRequest;
use App\Http\Requests\Api\PerfilRequest;
use App\Models\User;
use App\Services\DocumentoLegalService;
use App\Services\PerfilService;
use Illuminate\Container\Attributes\CurrentUser;

/**
 * Perfil do próprio usuário logado.
 */
final class PerfilController extends Controller
{
    public function __construct(
        private readonly PerfilService $perfilService,
        private readonly DocumentoLegalService $documentoLegalService,
    ) {}

    public function show(#[CurrentUser] User $user): PerfilData
    {
        return PerfilData::fromModel($this->perfilService->carregar($user), $this->documentoLegalService->temPendentes($user));
    }

    public function update(PerfilRequest $request, #[CurrentUser] User $user): PerfilData
    {
        return PerfilData::fromModel(
            $this->perfilService->atualizar($user, $request->toData()),
            $this->documentoLegalService->temPendentes($user),
        );
    }

    public function trocarFoto(FotoPerfilRequest $request, #[CurrentUser] User $user): PerfilData
    {
        return PerfilData::fromModel(
            $this->perfilService->trocarFoto($user, $request->foto()),
            $this->documentoLegalService->temPendentes($user),
        );
    }

    public function removerFoto(#[CurrentUser] User $user): PerfilData
    {
        return PerfilData::fromModel(
            $this->perfilService->removerFoto($user),
            $this->documentoLegalService->temPendentes($user),
        );
    }
}
