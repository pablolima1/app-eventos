<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Genero;

/**
 * Perfil agregado do público de um evento, com as regras de anonimato:
 * só aparece a partir de um mínimo de presenças, em faixas etárias, com percentuais arredondados
 * e grupos pequenos somados em "outros".
 */
final readonly class PerfilPublico
{
    /**
     * @param  list<int>  $faixasEtarias  Início de cada faixa, em ordem crescente
     */
    public function __construct(
        private int $minimoPresencas,
        private int $minimoPorGrupo,
        private int $arredondamento,
        private array $faixasEtarias,
    ) {}

    public static function fromConfig(): self
    {
        /** @var list<int> $faixas */
        $faixas = config('eventos.perfil_publico.faixas_etarias');

        return new self(
            minimoPresencas: config()->integer('eventos.perfil_publico.minimo_presencas'),
            minimoPorGrupo: config()->integer('eventos.perfil_publico.minimo_por_grupo'),
            arredondamento: config()->integer('eventos.perfil_publico.arredondamento'),
            faixasEtarias: $faixas,
        );
    }

    /**
     * @param  array<string, int>  $porGenero  Valor do enum Genero => quantidade
     * @param  array<int, int>  $porIdade  Idade => quantidade
     * @return array{disponivel: bool, total: int, minimo: int, generos: list<array{chave: string, label: string, percentual: int}>, faixas: list<array{chave: string, label: string, percentual: int}>}
     */
    public function calcular(array $porGenero, array $porIdade): array
    {
        $total = array_sum($porGenero);
        $resultado = ['disponivel' => false, 'total' => $total, 'minimo' => $this->minimoPresencas, 'generos' => [], 'faixas' => []];

        if ($total < $this->minimoPresencas) {
            return $resultado;
        }

        // "Prefiro não dizer" conta no total, mas não entra no gráfico de gênero.
        unset($porGenero[Genero::PrefiroNaoDizer->value]);
        $generos = [];

        foreach ($porGenero as $valor => $quantidade) {
            $genero = Genero::tryFrom($valor);

            if ($genero !== null && $quantidade > 0) {
                $generos[$genero->value] = ['label' => $genero->label(), 'quantidade' => $quantidade];
            }
        }

        return [
            ...$resultado,
            'disponivel' => true,
            'generos' => $this->percentuais($generos),
            'faixas' => $this->percentuais($this->agruparFaixas($porIdade)),
        ];
    }

    /**
     * @param  array<int, int>  $porIdade
     * @return array<string, array{label: string, quantidade: int}>
     */
    private function agruparFaixas(array $porIdade): array
    {
        $faixas = [];

        foreach ($this->faixasEtarias as $indice => $inicio) {
            $proxima = $this->faixasEtarias[$indice + 1] ?? null;
            $chave = $proxima === null ? "{$inicio}_mais" : "{$inicio}_".($proxima - 1);
            $label = $proxima === null ? "{$inicio}+" : "{$inicio}–".($proxima - 1);
            $quantidade = 0;

            foreach ($porIdade as $idade => $n) {
                if ($idade >= $inicio && ($proxima === null || $idade < $proxima)) {
                    $quantidade += $n;
                }
            }

            if ($quantidade > 0) {
                $faixas[$chave] = ['label' => $label, 'quantidade' => $quantidade];
            }
        }

        return $faixas;
    }

    /**
     * @param  array<string, array{label: string, quantidade: int}>  $grupos
     * @return list<array{chave: string, label: string, percentual: int}>
     */
    private function percentuais(array $grupos): array
    {
        $base = array_sum(array_column($grupos, 'quantidade'));

        if ($base === 0) {
            return [];
        }

        $visiveis = [];
        $outros = 0;

        foreach ($grupos as $chave => $grupo) {
            if ($grupo['quantidade'] < $this->minimoPorGrupo) {
                $outros += $grupo['quantidade'];

                continue;
            }

            $visiveis[] = ['chave' => $chave, 'label' => $grupo['label'], 'percentual' => $this->arredondar($grupo['quantidade'], $base)];
        }

        if ($outros > 0) {
            $visiveis[] = ['chave' => 'outros', 'label' => 'Outros', 'percentual' => $this->arredondar($outros, $base)];
        }

        return $visiveis;
    }

    private function arredondar(int $quantidade, int $base): int
    {
        return (int) (round($quantidade / $base * 100 / $this->arredondamento) * $this->arredondamento);
    }
}
