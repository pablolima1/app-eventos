<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EmailLoginRequest;
use App\Http\Requests\Api\GoogleLoginRequest;
use App\Http\Requests\Api\TelefoneLoginRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * Envia o código de 6 dígitos para o celular.
     */
    public function enviarCodigo(TelefoneLoginRequest $request): JsonResponse
    {
        $this->authService->solicitarCodigo($request->telefone());

        return response()->json([
            'mensagem' => 'Enviamos um código para o seu celular.',
            'validade_minutos' => AuthService::VALIDADE_CODIGO_MINUTOS,
        ], 202);
    }

    public function entrarComTelefone(TelefoneLoginRequest $request): JsonResponse
    {
        return response()->json($this->authService->entrarComTelefone(
            $request->telefone(),
            $request->string('codigo')->toString(),
            $request->dispositivo(),
        ));
    }

    /**
     * Envia o código de 6 dígitos para o e-mail.
     */
    public function enviarCodigoPorEmail(EmailLoginRequest $request): JsonResponse
    {
        $this->authService->solicitarCodigoPorEmail($request->email());

        return response()->json([
            'mensagem' => 'Enviamos um código para o seu e-mail.',
            'validade_minutos' => AuthService::VALIDADE_CODIGO_MINUTOS,
        ], 202);
    }

    public function entrarComEmail(EmailLoginRequest $request): JsonResponse
    {
        return response()->json($this->authService->entrarComEmail(
            $request->email(),
            $request->string('codigo')->toString(),
            $request->dispositivo(),
        ));
    }

    public function entrarComGoogle(GoogleLoginRequest $request): JsonResponse
    {
        return response()->json(
            $this->authService->entrarComGoogle($request->string('id_token')->toString(), $request->dispositivo()),
        );
    }

    /**
     * Revoga só o token deste aparelho.
     */
    public function sair(#[CurrentUser] User $user): Response
    {
        $this->authService->sair($user);

        return response()->noContent();
    }
}
