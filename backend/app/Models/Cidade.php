<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\PontoCast;
use App\Enums\Uf;
use App\Support\Coordenadas;
use Carbon\CarbonImmutable;
use Database\Factories\CidadeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property string $slug
 * @property Uf $uf
 * @property Coordenadas $localizacao
 * @property int $raio_km
 * @property bool $ativa
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['nome', 'slug', 'uf', 'localizacao', 'raio_km', 'ativa'])]
final class Cidade extends Model
{
    /** @use HasFactory<CidadeFactory> */
    use HasFactory;

    protected $table = 'cidades';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'raio_km' => 25,
        'ativa' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uf' => Uf::class,
            'localizacao' => PontoCast::class,
            'raio_km' => 'integer',
            'ativa' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Local, $this>
     */
    public function locais(): HasMany
    {
        return $this->hasMany(Local::class);
    }

    /**
     * @return HasMany<Evento, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class);
    }
}
