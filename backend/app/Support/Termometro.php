<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Nota de 0 a 100 de "vai estar cheio" (docs/MODELAGEM.md, seção 4).
 *
 * Cada sinal vira um valor de 0 a 1 comparado à média do próprio local: igual à média dá 0,5,
 * o dobro (ou mais) dá 1. Assim um bar pequeno lotado aparece como cheio. Locais com pouco
 * histórico usam uma média suavizada com a referência do config.
 */
final readonly class Termometro
{
    /**
     * @param  array{presencas: int|float, visualizacoes: int|float, historico: int|float}  $pesos
     */
    public function __construct(
        private array $pesos,
        private float $pesoTalvez,
        private float $referenciaPresencas,
        private float $referenciaVisualizacoes,
        private int $pesoReferencia,
        private int $minimoPresencas,
        private int $minimoVisualizacoes,
    ) {}

    public static function fromConfig(): self
    {
        /** @var array{presencas: int|float, visualizacoes: int|float, historico: int|float} $pesos */
        $pesos = config('eventos.termometro.pesos');

        return new self(
            pesos: $pesos,
            pesoTalvez: config()->float('eventos.termometro.peso_talvez'),
            referenciaPresencas: (float) config()->integer('eventos.termometro.referencia.presencas'),
            referenciaVisualizacoes: (float) config()->integer('eventos.termometro.referencia.visualizacoes'),
            pesoReferencia: config()->integer('eventos.termometro.peso_referencia'),
            minimoPresencas: config()->integer('eventos.termometro.minimo.presencas'),
            minimoVisualizacoes: config()->integer('eventos.termometro.minimo.visualizacoes'),
        );
    }

    public function pesoTalvez(): float
    {
        return $this->pesoTalvez;
    }

    /**
     * @return int|null null enquanto o evento não tem sinais suficientes
     */
    public function calcular(int $vou, int $talvez, int $visualizacoes, HistoricoPresencas $local, HistoricoPresencas $cidade): ?int
    {
        if ($vou + $talvez < $this->minimoPresencas && $visualizacoes < $this->minimoVisualizacoes) {
            return null;
        }

        $mediaLocalPresencas = $this->media($local->presencas, $local->eventos, $this->referenciaPresencas);
        $mediaLocalVisualizacoes = $this->media($local->visualizacoes, $local->eventos, $this->referenciaVisualizacoes);
        $mediaCidadePresencas = $this->media($cidade->presencas, $cidade->eventos, $this->referenciaPresencas);

        $sinais = [
            'presencas' => $this->sinal($vou + $talvez * $this->pesoTalvez, $mediaLocalPresencas),
            'visualizacoes' => $this->sinal($visualizacoes, $mediaLocalVisualizacoes),
            'historico' => $this->sinal($mediaLocalPresencas, $mediaCidadePresencas),
        ];

        $somaPesos = array_sum($this->pesos);

        if ($somaPesos <= 0) {
            return null;
        }

        $nota = 0.0;

        foreach ($sinais as $nome => $valor) {
            $nota += $valor * $this->pesos[$nome];
        }

        return (int) round($nota / $somaPesos * 100);
    }

    /**
     * Média suavizada: a referência entra como se fossem "pesoReferencia" eventos a mais.
     */
    private function media(float|int $soma, int $eventos, float $referencia): float
    {
        return ($soma + $this->pesoReferencia * $referencia) / max(1, $eventos + $this->pesoReferencia);
    }

    private function sinal(float|int $valor, float $media): float
    {
        return $media <= 0 ? 0.0 : min(1.0, $valor / (2 * $media));
    }
}
