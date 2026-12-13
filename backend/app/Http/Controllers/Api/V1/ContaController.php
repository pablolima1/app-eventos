<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\PerfilData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AceiteTermosRequest;
use App\Models\User;
use App\Services\ContaService;
use App\Services\DocumentoLegalService;
use App\Services\PerfilService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * LGPD na conta do usuário logado: aceite dos termos, baixar os dados e excluir a conta.
 */
final class ContaController extends Controller
{
    public function __construct(
        private readonly DocumentoLegalService $documentoLegalService,
        private readonly ContaService $contaService,
        private readonly PerfilService $perfilService,
    ) {}

    public function aceitarTermos(AceiteTermosRequest $request, #[CurrentUser] User $user): PerfilData
    {
        $this->documentoLegalService->aceitar($user, $request->versoes(), $request->ip());

        return PerfilData::fromModel($this->perfilService->carregar($user), termosPendentes: false);
    }

    public function exportar(#[CurrentUser] User $user): JsonResponse
    {
        return response()
            ->json($this->contaService->exportar($user), options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Content-Disposition', 'attachment; filename="meus-dados.json"');
    }

    public function excluir(#[CurrentUser] User $user): Response
    {
        $this->contaService->excluir($user);

        return response()->noContent();
    }
}
