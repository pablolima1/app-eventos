<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Usuário do Instagram a partir do que for colado: "@bar_x", "bar_x" ou o link do perfil.
 */
final class Instagram
{
    /**
     * "https://www.instagram.com/Bar_X/?hl=pt" => "bar_x" | "@bar_x" => "bar_x" | "" => null
     */
    public static function normalizar(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        if (preg_match('~instagram\.com/([^/?#\s]+)~i', $valor, $match) === 1) {
            $valor = $match[1];
        }

        $valor = strtolower(ltrim($valor, '@'));

        return $valor === '' ? null : $valor;
    }

    public static function url(string $usuario): string
    {
        return "https://www.instagram.com/{$usuario}/";
    }
}
