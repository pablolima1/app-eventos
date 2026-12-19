<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Data\UsuarioFiltrosData;
use App\Enums\ProvedorSocial;
use App\Models\User;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

#[Bind(UserRepository::class)]
interface UserRepositoryInterface
{
    public function findByTelefone(string $telefone): ?User;

    public function findByEmail(string $email): ?User;

    public function findByContaSocial(ProvedorSocial $provedor, string $provedorId): ?User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * Atributos protegidos (ex.: datas de verificação) são gravados sem passar pelo Fillable.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function forceUpdate(User $user, array $attributes): User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User;

    public function revogarTokenAtual(User $user): void;

    public function vincularContaSocial(User $user, ProvedorSocial $provedor, string $provedorId, ?string $email): void;

    public function criarToken(User $user, string $dispositivo): string;

    /**
     * Carrega tudo o que a pessoa pode baixar sobre si (LGPD, art. 18): presenças, aceites, contas
     * vinculadas, quem ela segue, locais seguidos e bloqueios.
     */
    public function carregarParaExportacao(User $user): User;

    /**
     * Apaga os vínculos sociais da conta: curtidas, seguidores (nos dois sentidos), bloqueios (nos dois
     * sentidos), locais seguidos, contas Google/Apple e todos os tokens. Presenças ficam a cargo do serviço.
     */
    public function removerVinculos(User $user): void;

    /**
     * Apaga os dados pessoais da linha (nome, contato, nascimento, gênero, Instagram...) e faz o soft delete.
     * A linha fica para denúncias e ações de moderação não perderem o histórico.
     */
    public function anonimizarEExcluir(User $user): void;

    /**
     * Conta ativa (não excluída, nem suspensa ou banida) pelo identificador público.
     */
    public function findActiveByPublicId(string $publicId): ?User;

    /**
     * Existe bloqueio entre os dois, em qualquer sentido?
     */
    public function isBlockedBetween(User $a, User $b): bool;

    public function follows(User $seguidor, User $seguido): bool;

    public function follow(User $seguidor, User $seguido): void;

    public function unfollow(User $seguidor, User $seguido): void;

    /**
     * Bloqueia e desfaz o "seguir" nos dois sentidos.
     */
    public function block(User $bloqueador, User $bloqueado): void;

    public function unblock(User $bloqueador, User $bloqueado): void;

    /**
     * Contas ativas que o usuário segue, mais recentes primeiro. `voce_segue` e `segue_voce` vêm calculados.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateFollowing(User $user, int $perPage): LengthAwarePaginator;

    /**
     * Contas ativas que seguem o usuário, mais recentes primeiro. `voce_segue` e `segue_voce` vêm calculados.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateFollowers(User $user, int $perPage): LengthAwarePaginator;

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateBlocked(User $user, int $perPage): LengthAwarePaginator;

    /**
     * Contas para o painel, com cidade, provedores sociais e `presencas_count`. Contas excluídas
     * (soft delete) ficam de fora. A busca olha nome, e-mail e Instagram.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForPanel(UsuarioFiltrosData $filtros, int $perPage): LengthAwarePaginator;

    /**
     * Encerra a sessão em todos os aparelhos.
     */
    public function revokeAllTokens(User $user): void;
}
