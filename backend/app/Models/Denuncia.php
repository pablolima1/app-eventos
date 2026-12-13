<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MotivoDenuncia;
use App\Enums\StatusDenuncia;
use Carbon\CarbonImmutable;
use Database\Factories\DenunciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Denúncia de um usuário, presença, evento ou local. O tipo segue o morph map do AppServiceProvider.
 *
 * @property int $id
 * @property int|null $denunciante_id
 * @property string $denunciavel_type
 * @property int $denunciavel_id
 * @property MotivoDenuncia $motivo
 * @property string|null $descricao
 * @property StatusDenuncia $status
 * @property int|null $resolvida_por
 * @property CarbonImmutable|null $resolvida_em
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $denunciante
 * @property-read User|Evento|Local|Presenca|null $denunciavel
 */
#[Fillable([
    'denunciante_id', 'denunciavel_type', 'denunciavel_id', 'motivo', 'descricao', 'status', 'resolvida_por',
    'resolvida_em',
])]
final class Denuncia extends Model
{
    /** @use HasFactory<DenunciaFactory> */
    use HasFactory;

    protected $table = 'denuncias';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'aberta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'motivo' => MotivoDenuncia::class,
            'status' => StatusDenuncia::class,
            'resolvida_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function denunciante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'denunciante_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function denunciavel(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolvidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolvida_por');
    }

    /**
     * @return HasMany<AcaoModeracao, $this>
     */
    public function acoesModeracao(): HasMany
    {
        return $this->hasMany(AcaoModeracao::class);
    }
}
