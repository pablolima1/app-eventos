<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DenunciaRequest;
use App\Models\User;
use App\Services\DenunciaService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class DenunciaController extends Controller
{
    public function __construct(
        private readonly DenunciaService $denunciaService,
    ) {}

    /**
     * Não devolve a denúncia: quem denuncia só precisa saber que ela chegou.
     */
    public function store(DenunciaRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $this->denunciaService->denunciar($user, $request->toData());

        return response()->json(['mensagem' => 'Recebemos sua denúncia. Obrigado por ajudar.'], 202);
    }
}
