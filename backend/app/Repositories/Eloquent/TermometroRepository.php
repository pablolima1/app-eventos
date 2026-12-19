<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\StatusEvento;
use App\Models\Evento;
use App\Repositories\Contracts\TermometroRepositoryInterface;
use App\Support\HistoricoPresencas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class TermometroRepository implements TermometroRepositoryInterface
{
    public function historicoDoLocal(Evento $evento, float $pesoTalvez, int $limite, CarbonImmutable $desde): HistoricoPresencas
    {
        $ultimos = $this->passados($desde, $evento)
            ->where('local_id', $evento->local_id)
            ->whereKeyNot($evento->id)
            ->select(['total_vou', 'total_talvez', 'total_visualizacoes'])
            ->orderByDesc('inicia_em')
            ->limit($limite);

        return $this->somar(DB::query()->fromSub($ultimos->toBase(), 'ultimos'), $pesoTalvez);
    }

    public function historicoDaCidade(Evento $evento, float $pesoTalvez, CarbonImmutable $desde): HistoricoPresencas
    {
        return $this->somar($this->passados($desde, $evento)->where('cidade_id', $evento->cidade_id)->toBase(), $pesoTalvez);
    }

    public function idsEmAndamentoAte(CarbonImmutable $ate): array
    {
        return array_values(Evento::query()
            ->where('status', StatusEvento::Publicado)
            ->where('inicia_em', '<=', $ate)
            ->whereRaw(
                'COALESCE(termina_em, DATE_ADD(inicia_em, INTERVAL ? HOUR)) >= ?',
                [config()->integer('eventos.duracao_padrao_horas'), now()],
            )
            ->orderBy('inicia_em')
            ->pluck('id')
            ->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->all());
    }

    public function salvarNota(Evento $evento, ?int $nota): void
    {
        $evento->forceFill(['termometro' => $nota])->save();
    }

    /**
     * Eventos passados do mesmo tipo: uma noite comum de bar não serve de régua para um show, e
     * vice-versa.
     *
     * @return Builder<Evento>
     */
    private function passados(CarbonImmutable $desde, Evento $evento): Builder
    {
        return Evento::query()
            ->where('tipo', $evento->tipo)
            ->where('status', StatusEvento::Publicado)
            ->where('inicia_em', '<', now())
            ->where('inicia_em', '>=', $desde);
    }

    private function somar(QueryBuilder $query, float $pesoTalvez): HistoricoPresencas
    {
        $linha = $query
            ->selectRaw('COUNT(*) as eventos, COALESCE(SUM(total_vou + total_talvez * ?), 0) as presencas, COALESCE(SUM(total_visualizacoes), 0) as visualizacoes', [$pesoTalvez])
            ->first();

        return new HistoricoPresencas(
            eventos: is_object($linha) && is_numeric($linha->eventos ?? null) ? (int) $linha->eventos : 0,
            presencas: is_object($linha) && is_numeric($linha->presencas ?? null) ? (float) $linha->presencas : 0.0,
            visualizacoes: is_object($linha) && is_numeric($linha->visualizacoes ?? null) ? (int) $linha->visualizacoes : 0,
        );
    }
}
