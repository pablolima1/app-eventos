<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TipoAtracao;
use Carbon\CarbonImmutable;
use Database\Factories\AtracaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Banda, DJ ou artista. Global: o mesmo artista se apresenta em várias cidades.
 *
 * @property int $id
 * @property string $nome
 * @property string $slug
 * @property TipoAtracao $tipo
 * @property string|null $instagram
 * @property string|null $foto_path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['nome', 'slug', 'tipo', 'instagram', 'foto_path'])]
final class Atracao extends Model
{
    /** @use HasFactory<AtracaoFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'atracoes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoAtracao::class,
        ];
    }

    /**
     * @return BelongsToMany<Evento, $this>
     */
    public function eventos(): BelongsToMany
    {
        return $this->belongsToMany(Evento::class, 'evento_atracao')->withPivot(['horario', 'ordem']);
    }
}
