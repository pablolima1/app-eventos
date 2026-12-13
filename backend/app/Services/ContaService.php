<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\RecalcularTermometro;
use App\Models\Consentimento;
use App\Models\ContaSocial;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use App\Repositories\Contracts\PresencaRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\Telefone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Direitos do titular (LGPD, art. 18): baixar os próprios dados e excluir a conta.
 * Regra de exclusão em docs/MODELAGEM.md ("Exclusão de conta").
 */
final class ContaService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly PresencaRepositoryInterface $presencaRepository,
    ) {}

    /**
     * Tudo o que o app guarda sobre a pessoa, num formato legível (vira o arquivo meus-dados.json).
     *
     * @return array<string, mixed>
     */
    public function exportar(User $user): array
    {
        $user = $this->userRepository->carregarParaExportacao($user);

        return [
            'gerado_em' => now()->toIso8601String(),
            'perfil' => [
                'id' => $user->public_id,
                'nome' => $user->name,
                'email' => $user->email,
                'telefone' => $user->telefone !== null ? Telefone::format($user->telefone) : null,
                'data_nascimento' => $user->data_nascimento?->toDateString(),
                'genero' => $user->genero?->value,
                'instagram' => $user->instagram,
                'bio' => $user->bio,
                'cidade' => $user->cidade?->nome,
                'visibilidade_padrao' => $user->visibilidade_padrao->value,
                'conta_criada_em' => $user->created_at?->toIso8601String(),
            ],
            'contas_vinculadas' => $user->contasSociais->map(fn (ContaSocial $conta): array => [
                'provedor' => $conta->provedor->value,
                'email' => $conta->email,
                'vinculada_em' => $conta->created_at?->toIso8601String(),
            ])->all(),
            'presencas' => $user->presencas->map(fn (Presenca $presenca): array => [
                'evento' => $presenca->evento->titulo,
                'local' => $presenca->evento->local->nome,
                'inicia_em' => $presenca->evento->inicia_em->toIso8601String(),
                'status' => $presenca->status->value,
                'visibilidade' => $presenca->visibilidade->value,
                'confirmada_em' => $presenca->created_at?->toIso8601String(),
            ])->all(),
            'seguindo' => $user->seguindo->map(fn (User $seguido): string => $seguido->name)->all(),
            'locais_seguidos' => $user->locaisSeguidos->map(fn (Local $local): string => $local->nome)->all(),
            'bloqueados' => $user->bloqueados->map(fn (User $bloqueado): string => $bloqueado->name)->all(),
            'aceites' => $user->consentimentos->map(fn (Consentimento $aceite): array => [
                'documento' => $aceite->documentoLegal->tipo->label(),
                'versao' => $aceite->documentoLegal->versao,
                'aceito_em' => $aceite->aceito_em->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Apaga presenças e vínculos, anonimiza os dados pessoais e encerra todas as sessões.
     * Denúncias e ações de moderação ficam, ligadas a uma conta anônima.
     */
    public function excluir(User $user): void
    {
        $avatar = $user->avatar_path;

        DB::transaction(function () use ($user): void {
            foreach ($this->presencaRepository->deleteAllForUser($user) as $evento) {
                $this->presencaRepository->refreshTotals($evento);
                RecalcularTermometro::dispatch($evento->id)->afterCommit();
            }

            $this->userRepository->removerVinculos($user);
            $this->userRepository->anonimizarEExcluir($user);
        });

        if ($avatar !== null) {
            Storage::delete($avatar);
        }
    }
}
