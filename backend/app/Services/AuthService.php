<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\PerfilData;
use App\Data\SessaoData;
use App\Enums\ProvedorSocial;
use App\Enums\StatusUsuario;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Contracts\EnviadorDeCodigo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login do app: código por SMS/WhatsApp ou Google. Não há senha para o público.
 */
final class AuthService
{
    public const int VALIDADE_CODIGO_MINUTOS = 10;

    public const int TENTATIVAS_POR_CODIGO = 5;

    public const int INTERVALO_REENVIO_SEGUNDOS = 60;

    public const int CODIGOS_POR_HORA = 5;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly EnviadorDeCodigo $enviadorDeCodigo,
        private readonly VerificadorGoogle $verificadorGoogle,
        private readonly DocumentoLegalService $documentoLegalService,
    ) {}

    /**
     * @param  string  $telefone  Celular com DDD, só dígitos
     *
     * @throws ValidationException quando o limite de envios foi atingido
     */
    public function solicitarCodigo(string $telefone): void
    {
        $limites = [
            "codigo-login:reenvio:{$telefone}" => [1, self::INTERVALO_REENVIO_SEGUNDOS],
            "codigo-login:hora:{$telefone}" => [self::CODIGOS_POR_HORA, 3600],
        ];

        foreach ($limites as $chave => [$maximo]) {
            if (RateLimiter::tooManyAttempts($chave, $maximo)) {
                throw ValidationException::withMessages([
                    'telefone' => 'Aguarde '.RateLimiter::availableIn($chave).' segundos para pedir outro código.',
                ]);
            }
        }

        foreach ($limites as $chave => [, $segundos]) {
            RateLimiter::hit($chave, $segundos);
        }

        $codigo = (string) random_int(100000, 999999);

        Cache::put($this->chaveDoCodigo($telefone), [
            'hash' => $this->hashDoCodigo($telefone, $codigo),
            'tentativas' => 0,
        ], now()->addMinutes(self::VALIDADE_CODIGO_MINUTOS));

        $this->enviadorDeCodigo->enviar($telefone, $codigo);
    }

    /**
     * Confere o código e entra (ou cria a conta). O código vale uma vez só.
     *
     * @throws ValidationException quando o código está errado ou expirou
     * @throws AuthorizationException quando a conta está suspensa ou banida
     */
    public function entrarComTelefone(string $telefone, string $codigo, string $dispositivo): SessaoData
    {
        $chave = $this->chaveDoCodigo($telefone);
        $salvo = Cache::get($chave);

        if (! is_array($salvo) || ! is_string($salvo['hash'] ?? null) || ! is_int($salvo['tentativas'] ?? null)) {
            throw ValidationException::withMessages(['codigo' => 'Código expirado. Peça um novo código.']);
        }

        if (! hash_equals($salvo['hash'], $this->hashDoCodigo($telefone, $codigo))) {
            $tentativas = $salvo['tentativas'] + 1;

            if ($tentativas >= self::TENTATIVAS_POR_CODIGO) {
                Cache::forget($chave);

                throw ValidationException::withMessages(['codigo' => 'Muitas tentativas. Peça um novo código.']);
            }

            Cache::put($chave, [...$salvo, 'tentativas' => $tentativas], now()->addMinutes(self::VALIDADE_CODIGO_MINUTOS));

            throw ValidationException::withMessages(['codigo' => 'Código incorreto.']);
        }

        Cache::forget($chave);

        $user = $this->userRepository->findByTelefone($telefone);
        $novo = $user === null;
        $user ??= $this->userRepository->create(['name' => '', 'telefone' => $telefone]);

        $this->garantirContaAtiva($user);

        if ($user->telefone_verificado_em === null) {
            $this->userRepository->forceUpdate($user, ['telefone_verificado_em' => now()]);
        }

        return $this->sessao($user, $dispositivo, $novo);
    }

    /**
     * Entra pela conta Google. Se o e-mail (verificado) já tiver conta, vincula a ela.
     *
     * @throws ValidationException quando o token do Google é inválido
     * @throws AuthorizationException quando a conta está suspensa ou banida
     */
    public function entrarComGoogle(string $idToken, string $dispositivo): SessaoData
    {
        $google = $this->verificadorGoogle->verificar($idToken);
        $email = $google['email_verificado'] && $google['email'] !== null ? mb_strtolower($google['email']) : null;

        $user = $this->userRepository->findByContaSocial(ProvedorSocial::Google, $google['sub']);
        $novo = false;

        if ($user === null) {
            [$user, $novo] = DB::transaction(function () use ($google, $email): array {
                $existente = $email !== null ? $this->userRepository->findByEmail($email) : null;
                $user = $existente ?? $this->userRepository->create(['name' => $google['nome'] ?? '', 'email' => $email]);

                if ($existente === null && $email !== null) {
                    $this->userRepository->forceUpdate($user, ['email_verified_at' => now()]);
                }

                $this->userRepository->vincularContaSocial($user, ProvedorSocial::Google, $google['sub'], $google['email']);

                return [$user, $existente === null];
            });
        }

        $this->garantirContaAtiva($user);

        return $this->sessao($user, $dispositivo, $novo);
    }

    public function sair(User $user): void
    {
        $this->userRepository->revogarTokenAtual($user);
    }

    /**
     * Barra conta banida ou com suspensão vigente.
     *
     * @throws AuthorizationException
     */
    public function garantirContaAtiva(User $user): void
    {
        $suspensaoVigente = $user->status === StatusUsuario::Suspenso
            && ($user->suspenso_ate === null || $user->suspenso_ate->isFuture());

        // Suspensão vencida: a conta volta a ficar ativa (e a aparecer para os outros) no primeiro acesso.
        if ($user->status === StatusUsuario::Suspenso && ! $suspensaoVigente) {
            $this->userRepository->forceUpdate($user, ['status' => StatusUsuario::Ativo, 'suspenso_ate' => null]);
        }

        if ($user->status === StatusUsuario::Banido || $suspensaoVigente) {
            throw new AuthorizationException('Sua conta está suspensa. Fale com o suporte.');
        }
    }

    private function sessao(User $user, string $dispositivo, bool $novo): SessaoData
    {
        $user->loadMissing('cidade');

        return new SessaoData(
            token: $this->userRepository->criarToken($user, $dispositivo),
            novo_usuario: $novo,
            usuario: PerfilData::fromModel($user, $this->documentoLegalService->temPendentes($user)),
        );
    }

    private function chaveDoCodigo(string $telefone): string
    {
        return "codigo-login:{$telefone}";
    }

    /**
     * O código nunca fica em texto puro no cache.
     */
    private function hashDoCodigo(string $telefone, string $codigo): string
    {
        return hash_hmac('sha256', "{$telefone}|{$codigo}", config()->string('app.key'));
    }
}
