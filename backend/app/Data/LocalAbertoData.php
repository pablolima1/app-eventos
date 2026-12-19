<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Evento;
use App\Models\Local;
use App\Models\User;
use App\Support\Funcionamento;
use Spatie\LaravelData\Data;

/**
 * Local em "Abertos agora" no app: aberto (até `fecha_em`) ou abrindo mais tarde hoje (`abre_em`),
 * pelo horário semanal. `evento` é a noite do local: a de funcionamento ou o evento especial que a
 * substituiu. O card abre a página dele, com presença, quem vai e público.
 */
final class LocalAbertoData extends Data
{
    public function __construct(
        public EventoResumoData $evento,
        public bool $aberto_agora,
        public string $abre_em,
        public string $fecha_em,
        public ?int $distancia_m,
    ) {}

    /**
     * @param  list<User>|null  $amigos  Amigos de quem está logado que vão (null sem login)
     */
    public static function fromLocal(Local $local, Funcionamento $funcionamento, Evento $noite, ?array $amigos = null): self
    {
        // distancia_m só existe quando a busca tem um ponto de referência.
        $distancia = $local->getAttributes()['distancia_m'] ?? null;

        return new self(
            evento: EventoResumoData::fromModel($noite, $amigos),
            aberto_agora: $funcionamento->aberto,
            abre_em: $funcionamento->abre->toIso8601String(),
            fecha_em: $funcionamento->fecha->toIso8601String(),
            distancia_m: is_numeric($distancia) ? (int) round((float) $distancia) : null,
        );
    }
}
