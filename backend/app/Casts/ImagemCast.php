<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Imagem;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Coluna JSON <-> App\Support\Imagem.
 *
 * @implements CastsAttributes<Imagem|null, mixed>
 */
final class ImagemCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Imagem
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $dados = json_decode($value, true);

        return is_array($dados) ? Imagem::fromArray($dados) : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof Imagem) {
            throw new InvalidArgumentException('Use App\Support\Imagem.');
        }

        return json_encode($value->toArray(), JSON_THROW_ON_ERROR);
    }
}
