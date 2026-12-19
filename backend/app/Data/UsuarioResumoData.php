<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PapelUsuario;
use App\Enums\StatusUsuario;
use App\Models\ContaSocial;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * Uma conta na listagem do painel. Espera `cidade` e `contasSociais` carregados e `presencas_count`
 * da consulta. Telefone e data de nascimento ficam de fora.
 */
final class UsuarioResumoData extends Data
{
    /**
     * @param  list<string>  $entrou_com  Provedores de login social vinculados (ex.: Google).
     */
    public function __construct(
        public int $id,
        public string $public_id,
        public ?string $nome,
        public ?string $email,
        public ?string $instagram,
        public ?string $avatar_url,
        public ?string $cidade_nome,
        public PapelUsuario $papel,
        public string $papel_label,
        public StatusUsuario $status,
        public string $status_label,
        public ?string $suspenso_ate,
        public array $entrou_com,
        public int $presencas_count,
        public string $criado_em,
    ) {}

    public static function fromModel(User $user): self
    {
        $presencas = $user->getAttributes()['presencas_count'] ?? 0;

        return new self(
            id: $user->id,
            public_id: $user->public_id,
            nome: $user->name !== '' ? $user->name : null,
            email: $user->email,
            instagram: $user->instagram,
            avatar_url: $user->avatarUrl(),
            cidade_nome: $user->cidade?->nome,
            papel: $user->papel,
            papel_label: $user->papel->label(),
            status: $user->status,
            status_label: $user->status->label(),
            suspenso_ate: $user->suspenso_ate?->toIso8601String(),
            entrou_com: array_values(array_unique($user->contasSociais
                ->map(fn (ContaSocial $conta): string => $conta->provedor->label())
                ->all())),
            presencas_count: is_numeric($presencas) ? (int) $presencas : 0,
            criado_em: $user->created_at?->toIso8601String() ?? '',
        );
    }
}
