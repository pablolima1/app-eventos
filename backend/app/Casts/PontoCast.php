<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Coordenadas;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Converte uma coluna POINT SRID 4326 do MySQL em Coordenadas, e vice-versa.
 *
 * O MySQL guarda a geometria no formato interno: SRID (4 bytes, little-endian) seguido do WKB
 * (ordem dos bytes, tipo e as coordenadas X e Y em double). Internamente X é a longitude e Y
 * a latitude, mesmo que o SQL do SRID 4326 escreva POINT(latitude longitude).
 *
 * @implements CastsAttributes<Coordenadas|null, mixed>
 */
final class PontoCast implements CastsAttributes
{
    private const int SRID = 4326;

    private const int WKB_LITTLE_ENDIAN = 1;

    private const int WKB_POINT = 1;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Coordenadas
    {
        if (! is_string($value)) {
            return null;
        }

        if (strlen($value) !== 25) {
            throw new InvalidArgumentException("A coluna {$key} não contém um POINT válido.");
        }

        /** @var array{srid: int, ordem: int, tipo: int} $cabecalho */
        $cabecalho = unpack('Vsrid/Cordem/Vtipo', $value);

        if ($cabecalho['ordem'] !== self::WKB_LITTLE_ENDIAN || $cabecalho['tipo'] !== self::WKB_POINT) {
            throw new InvalidArgumentException("A coluna {$key} não contém um POINT válido.");
        }

        /** @var array{x: float, y: float} $ponto */
        $ponto = unpack('ex/ey', $value, 9);

        return new Coordenadas(latitude: $ponto['y'], longitude: $ponto['x']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof Coordenadas) {
            throw new InvalidArgumentException("A coluna {$key} espera uma instância de Coordenadas.");
        }

        return pack('VCVee', self::SRID, self::WKB_LITTLE_ENDIAN, self::WKB_POINT, $value->longitude, $value->latitude);
    }
}
