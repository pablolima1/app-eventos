<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class Slug
{
    /**
     * Slug a partir do texto, com sufixo numérico (-2, -3...) enquanto já existir.
     *
     * @param  callable(string): bool  $existe
     */
    public static function unico(string $texto, callable $existe): string
    {
        $base = Str::slug($texto) ?: 'item';
        $slug = $base;

        for ($sufixo = 2; $existe($slug); $sufixo++) {
            $slug = "{$base}-{$sufixo}";
        }

        return $slug;
    }
}
