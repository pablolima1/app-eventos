<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\DigitsOnlyCast;
use App\Casts\ImagemCast;
use App\Casts\PontoCast;
use App\Support\Coordenadas;
use App\Support\Imagem;
use Carbon\CarbonImmutable;
use Database\Factories\LocalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bar, casa de shows, praça, clube: onde os eventos acontecem.
 *
 * @property int $id
 * @property int $cidade_id
 * @property string $nome
 * @property string $slug
 * @property string|null $descricao
 * @property string|null $cep
 * @property string|null $logradouro
 * @property string|null $numero
 * @property string|null $bairro
 * @property Coordenadas $localizacao
 * @property string|null $instagram
 * @property string|null $telefone
 * @property Imagem|null $capa
 * @property bool $parceiro
 * @property bool $verificado
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Cidade $cidade
 */
#[Fillable([
    'cidade_id', 'nome', 'slug', 'descricao', 'cep', 'logradouro', 'numero', 'bairro', 'localizacao',
    'instagram', 'telefone', 'capa', 'parceiro', 'verificado',
])]
final class Local extends Model
{
    /** @use HasFactory<LocalFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'locais';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'parceiro' => false,
        'verificado' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capa' => ImagemCast::class,
            'cep' => DigitsOnlyCast::class,
            'telefone' => DigitsOnlyCast::class,
            'localizacao' => PontoCast::class,
            'parceiro' => 'boolean',
            'verificado' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Cidade, $this>
     */
    public function cidade(): BelongsTo
    {
        return $this->belongsTo(Cidade::class);
    }

    /**
     * @return HasMany<Evento, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function seguidores(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'locais_seguidos');
    }
}
