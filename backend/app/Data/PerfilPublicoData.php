<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Perfil agregado do público (App\Support\PerfilPublico). Vazio enquanto `disponivel` for falso.
 */
final class PerfilPublicoData extends Data
{
    /**
     * @param  list<GrupoPerfilData>  $generos
     * @param  list<GrupoPerfilData>  $faixas
     */
    public function __construct(
        public bool $disponivel,
        public int $total,
        public int $minimo,
        public array $generos,
        public array $faixas,
    ) {}

    /**
     * @param  array{disponivel: bool, total: int, minimo: int, generos: list<array{chave: string, label: string, percentual: int}>, faixas: list<array{chave: string, label: string, percentual: int}>}  $perfil
     */
    public static function fromArray(array $perfil): self
    {
        return new self(
            disponivel: $perfil['disponivel'],
            total: $perfil['total'],
            minimo: $perfil['minimo'],
            generos: self::grupos($perfil['generos']),
            faixas: self::grupos($perfil['faixas']),
        );
    }

    /**
     * @param  list<array{chave: string, label: string, percentual: int}>  $lista
     * @return list<GrupoPerfilData>
     */
    private static function grupos(array $lista): array
    {
        $grupos = [];

        foreach ($lista as $grupo) {
            $grupos[] = new GrupoPerfilData($grupo['chave'], $grupo['label'], $grupo['percentual']);
        }

        return $grupos;
    }
}
