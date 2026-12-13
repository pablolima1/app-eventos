<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\MotivoDenuncia;
use App\Enums\StatusDenuncia;
use App\Enums\TipoAlvoDenuncia;
use App\Models\Denuncia;
use App\Models\Evento;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * Uma denúncia na fila do painel. Espera `denunciante` e `denunciavel` carregados.
 * `denuncias_pendentes_do_alvo` vem da consulta (quantas denúncias ainda abertas o mesmo alvo tem).
 */
final class DenunciaResumoData extends Data
{
    public function __construct(
        public int $id,
        public ?TipoAlvoDenuncia $tipo,
        public string $alvo_nome,
        public MotivoDenuncia $motivo,
        public string $motivo_label,
        public ?string $descricao,
        public StatusDenuncia $status,
        public string $status_label,
        public ?string $denunciante_nome,
        public string $criada_em,
        public int $denuncias_pendentes_do_alvo,
    ) {}

    public static function fromModel(Denuncia $denuncia): self
    {
        $alvo = $denuncia->denunciavel;
        $pendentes = $denuncia->getAttributes()['pendentes_do_alvo'] ?? 0;

        return new self(
            id: $denuncia->id,
            tipo: TipoAlvoDenuncia::tryFrom($denuncia->denunciavel_type),
            alvo_nome: match (true) {
                $alvo instanceof User => $alvo->name !== '' ? $alvo->name : 'Pessoa sem nome',
                $alvo instanceof Evento => $alvo->titulo,
                default => 'Removido ou excluído',
            },
            motivo: $denuncia->motivo,
            motivo_label: $denuncia->motivo->label(),
            descricao: $denuncia->descricao,
            status: $denuncia->status,
            status_label: $denuncia->status->label(),
            denunciante_nome: $denuncia->denunciante?->name,
            criada_em: $denuncia->created_at?->toIso8601String() ?? '',
            denuncias_pendentes_do_alvo: is_numeric($pendentes) ? (int) $pendentes : 0,
        );
    }
}
