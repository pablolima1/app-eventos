<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SugestaoEventoRequest;
use App\Models\User;
use App\Services\SugestaoEventoService;
use Illuminate\Http\JsonResponse;

/**
 * "Divulgue seu evento": aberto a quem não tem conta. Se a pessoa estiver logada, a sugestão fica ligada a ela.
 */
final class SugestaoEventoController extends Controller
{
    public function __construct(
        private readonly SugestaoEventoService $sugestaoService,
    ) {}

    public function store(SugestaoEventoRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $this->sugestaoService->enviar($request->toData(), $user instanceof User ? $user : null);

        return response()->json([
            'mensagem' => 'Recebemos seu evento! A equipe confere e publica em até 1 dia útil.',
        ], 202);
    }
}
