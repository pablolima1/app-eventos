<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\StatusEvento;
use App\Enums\StatusUsuario;
use App\Enums\TipoAlvoDenuncia;
use App\Enums\TipoEvento;
use App\Models\Evento;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * O que a moderação precisa ver do alvo de uma denúncia. Sem contato nem idade: só o necessário para decidir.
 * Para evento, espera `local` carregado. `horario_do_local`: o evento é um horário de funcionamento,
 * que se acerta no cadastro do local (`local_id`), não no evento.
 */
final class AlvoModeracaoData extends Data
{
    public function __construct(
        public TipoAlvoDenuncia $tipo,
        public string $nome,
        public ?string $avatar_url,
        public ?string $instagram,
        public ?string $bio,
        public ?StatusUsuario $status_usuario,
        public ?string $status_usuario_label,
        public ?string $suspenso_ate,
        public ?string $desde,
        public ?StatusEvento $status_evento,
        public ?string $local,
        public ?string $inicia_em,
        public ?int $evento_id,
        public bool $equipe,
        public ?int $local_id = null,
        public bool $horario_do_local = false,
    ) {}

    public static function fromModel(User|Evento $alvo): self
    {
        if ($alvo instanceof Evento) {
            return new self(
                tipo: TipoAlvoDenuncia::Evento,
                nome: $alvo->titulo,
                avatar_url: null,
                instagram: null,
                bio: $alvo->descricao,
                status_usuario: null,
                status_usuario_label: null,
                suspenso_ate: null,
                desde: null,
                status_evento: $alvo->status,
                local: $alvo->local->nome,
                inicia_em: $alvo->inicia_em->toIso8601String(),
                evento_id: $alvo->id,
                equipe: false,
                local_id: $alvo->local_id,
                horario_do_local: $alvo->tipo === TipoEvento::Funcionamento,
            );
        }

        return new self(
            tipo: TipoAlvoDenuncia::Usuario,
            nome: $alvo->name !== '' ? $alvo->name : 'Pessoa sem nome',
            avatar_url: $alvo->avatarUrl(),
            instagram: $alvo->instagram,
            bio: $alvo->bio,
            status_usuario: $alvo->status,
            status_usuario_label: $alvo->status->label(),
            suspenso_ate: $alvo->suspenso_ate?->toIso8601String(),
            desde: $alvo->created_at?->toIso8601String(),
            status_evento: null,
            local: null,
            inicia_em: null,
            evento_id: null,
            equipe: $alvo->papel->acessaPainel(),
        );
    }
}
