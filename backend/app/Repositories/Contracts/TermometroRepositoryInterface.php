<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Evento;
use App\Repositories\Eloquent\TermometroRepository;
use App\Support\HistoricoPresencas;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;

#[Bind(TermometroRepository::class)]
interface TermometroRepositoryInterface
{
    /**
     * Últimos eventos publicados do local que já começaram (sem contar o próprio evento).
     */
    public function historicoDoLocal(Evento $evento, float $pesoTalvez, int $limite, CarbonImmutable $desde): HistoricoPresencas;

    /**
     * Eventos publicados da cidade que já começaram desde a data.
     */
    public function historicoDaCidade(Evento $evento, float $pesoTalvez, CarbonImmutable $desde): HistoricoPresencas;

    /**
     * IDs dos eventos publicados que ainda não terminaram e começam até a data informada.
     *
     * @return list<int>
     */
    public function idsEmAndamentoAte(CarbonImmutable $ate): array;

    public function salvarNota(Evento $evento, ?int $nota): void;
}
