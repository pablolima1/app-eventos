<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Genero;
use App\Enums\StatusPresenca;
use App\Enums\Visibilidade;
use Carbon\CarbonImmutable;
use Database\Factories\PresencaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Sinalização de que alguém vai (ou talvez vá) a um evento.
 *
 * Gênero e idade são cópias do perfil no momento da confirmação, usadas só nas estatísticas
 * agregadas. A idade nunca sai pela API.
 *
 * @property int $id
 * @property int $evento_id
 * @property int $user_id
 * @property-read Evento $evento
 * @property-read User $user
 * @property StatusPresenca $status
 * @property Visibilidade $visibilidade
 * @property Genero $genero
 * @property int $idade
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['evento_id', 'user_id', 'status', 'visibilidade', 'genero', 'idade'])]
#[Hidden(['idade'])]
final class Presenca extends Model
{
    /** @use HasFactory<PresencaFactory> */
    use HasFactory;

    protected $table = 'presencas';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'visibilidade' => 'anonima',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPresenca::class,
            'visibilidade' => Visibilidade::class,
            'genero' => Genero::class,
            'idade' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Evento, $this>
     */
    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Usuários que curtiram esta presença.
     *
     * @return BelongsToMany<User, $this>
     */
    public function curtidas(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'curtidas_presenca');
    }
}
