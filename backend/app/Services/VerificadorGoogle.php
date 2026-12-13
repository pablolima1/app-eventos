<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Valida o ID token do "Entrar com Google" no endpoint tokeninfo do Google.
 */
final class VerificadorGoogle
{
    private const string TOKENINFO_URL = 'https://oauth2.googleapis.com/tokeninfo';

    /**
     * @return array{sub: string, email: string|null, email_verificado: bool, nome: string|null}
     *
     * @throws ValidationException quando o token é inválido, expirou ou foi emitido para outro app
     */
    public function verificar(string $idToken): array
    {
        $resposta = Http::timeout(5)->retry(2, 200, throw: false)
            ->get(self::TOKENINFO_URL, ['id_token' => $idToken]);
        $dados = $resposta->json();
        $clientId = config('services.google.client_id');

        if (! $resposta->successful()
            || ! is_array($dados)
            || ! is_string($dados['sub'] ?? null)
            || ! is_string($clientId) || $clientId === ''
            || ($dados['aud'] ?? null) !== $clientId
            || ! in_array($dados['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw ValidationException::withMessages(['id_token' => 'Não foi possível confirmar o login com o Google.']);
        }

        return [
            'sub' => $dados['sub'],
            'email' => is_string($dados['email'] ?? null) ? $dados['email'] : null,
            'email_verificado' => in_array($dados['email_verified'] ?? null, [true, 'true'], true),
            'nome' => is_string($dados['name'] ?? null) ? $dados['name'] : null,
        ];
    }
}
