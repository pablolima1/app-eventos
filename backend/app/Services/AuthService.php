<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\PerfilData;
use App\Data\SessaoData;
use App\Enums\ProvedorSocial;
use App\Enums\StatusUsuario;
use App\Mail\CodigoDeLogin;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Contracts\EnviadorDeCodigo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login do app: código por e-mail, por SMS/WhatsApp ou Google. Não há senha para o público.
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
        $codigo = $this->gerarCodigo($telefone, 'telefone');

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
        $this->conferirCodigo($telefone, $codigo);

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
     * @param  string  $email  Em minúsculas
     *
     * @throws ValidationException quando o limite de envios foi atingido
     */
    public function solicitarCodigoPorEmail(string $email): void
    {
        $codigo = $this->gerarCodigo("email:{$email}", 'email');

        Mail::to($email)->send(new CodigoDeLogin($codigo));
    }

    /**
     * Confere o código e entra (ou cria a conta). Quem recebeu o código provou que o e-mail é seu,
     * então a conta criada pelo Google com o mesmo e-mail é a mesma.
     *
     * @throws ValidationException quando o código está errado ou expirou
     * @throws AuthorizationException quando a conta está suspensa ou banida
     */
    public function entrarComEmail(string $email, string $codigo, string $dispositivo): SessaoData
    {
        $this->conferirCodigo("email:{$email}", $codigo);

        $user = $this->userRepository->findByEmail($email);
        $novo = $user === null;
        $user ??= $this->userRepository->create(['name' => '', 'email' => $email]);

        $this->garantirContaAtiva($user);

        if ($user->email_verified_at === null) {
            $this->userRepository->forceUpdate($user, ['email_verified_at' => now()]);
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

    /**
     * Gera o código e guarda o hash no cache, respeitando o intervalo de reenvio e o limite por hora.
     *
     * @param  string  $destino  Telefone ou "email:<endereço>"
     * @param  string  $campo  Campo que recebe o erro de limite
     *
     * @throws ValidationException quando o limite de envios foi atingido
     */
    private function gerarCodigo(string $destino, string $campo): string
    {
        $limites = [
            "codigo-login:reenvio:{$destino}" => [1, self::INTERVALO_REENVIO_SEGUNDOS],
            "codigo-login:hora:{$destino}" => [self::CODIGOS_POR_HORA, 3600],
        ];

        foreach ($limites as $chave => [$maximo]) {
            if (RateLimiter::tooManyAttempts($chave, $maximo)) {
                throw ValidationException::withMessages([
                    $campo => 'Aguarde '.RateLimiter::availableIn($chave).' segundos para pedir outro código.',
                ]);
            }
        }

        foreach ($limites as $chave => [, $segundos]) {
            RateLimiter::hit($chave, $segundos);
        }

        $codigo = (string) random_int(100000, 999999);

        Cache::put($this->chaveDoCodigo($destino), [
            'hash' => $this->hashDoCodigo($destino, $codigo),
            'tentativas' => 0,
        ], now()->addMinutes(self::VALIDADE_CODIGO_MINUTOS));

        return $codigo;
    }

    /**
     * Confere e consome o código. Depois de 5 erros o código deixa de valer.
     *
     * @throws ValidationException quando o código está errado ou expirou
     */
    private function conferirCodigo(string $destino, string $codigo): void
    {
        $chave = $this->chaveDoCodigo($destino);
        $salvo = Cache::get($chave);

        if (! is_array($salvo) || ! is_string($salvo['hash'] ?? null) || ! is_int($salvo['tentativas'] ?? null)) {
            throw ValidationException::withMessages(['codigo' => 'Código expirado. Peça um novo código.']);
        }

        if (! hash_equals($salvo['hash'], $this->hashDoCodigo($destino, $codigo))) {
            $tentativas = $salvo['tentativas'] + 1;

            if ($tentativas >= self::TENTATIVAS_POR_CODIGO) {
                Cache::forget($chave);

                throw ValidationException::withMessages(['codigo' => 'Muitas tentativas. Peça um novo código.']);
            }

            Cache::put($chave, [...$salvo, 'tentativas' => $tentativas], now()->addMinutes(self::VALIDADE_CODIGO_MINUTOS));

            throw ValidationException::withMessages(['codigo' => 'Código incorreto.']);
        }

        Cache::forget($chave);
    }

    private function chaveDoCodigo(string $destino): string
    {
        return "codigo-login:{$destino}";
    }

    /**
     * O código nunca fica em texto puro no cache.
     */
    private function hashDoCodigo(string $destino, string $codigo): string
    {
        return hash_hmac('sha256', "{$destino}|{$codigo}", config()->string('app.key'));
    }
}
