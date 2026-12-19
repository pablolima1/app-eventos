<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Genero;
use App\Enums\StatusPresenca;
use App\Enums\StatusUsuario;
use App\Enums\Visibilidade;
use Carbon\CarbonImmutable;
use Database\Factories\PresencaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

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

    /**
     * Presenças abertas que o visitante pode ver (docs/MODELAGEM.md, "Quem pode ver uma presença
     * aberta"): sem bloqueio entre os dois, conta ativa, e visibilidade `todos`, `quem_sigo` (a pessoa
     * segue o visitante) ou `mutuos` (os dois se seguem). Nunca as anônimas, nem a do próprio visitante.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visivelPara(Builder $query, User $visitante): void
    {
        $pessoaSegueVisitante = fn (QueryBuilder $query) => $query
            ->selectRaw('1')->from('seguidores')
            ->whereColumn('seguidores.seguidor_id', 'presencas.user_id')
            ->where('seguidores.seguido_id', $visitante->id);

        $query->where('presencas.user_id', '!=', $visitante->id)
            ->whereExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')->from('users')
                ->whereColumn('users.id', 'presencas.user_id')
                ->whereNull('users.deleted_at')
                ->where('users.status', StatusUsuario::Ativo->value))
            ->whereNotExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')->from('bloqueios')
                ->where(fn (QueryBuilder $query) => $query
                    ->where('bloqueios.bloqueador_id', $visitante->id)
                    ->whereColumn('bloqueios.bloqueado_id', 'presencas.user_id'))
                ->orWhere(fn (QueryBuilder $query) => $query
                    ->whereColumn('bloqueios.bloqueador_id', 'presencas.user_id')
                    ->where('bloqueios.bloqueado_id', $visitante->id)))
            ->where(fn (Builder $query) => $query
                ->where('presencas.visibilidade', Visibilidade::Todos)
                ->orWhere(fn (Builder $query) => $query
                    ->where('presencas.visibilidade', Visibilidade::QuemSigo)
                    ->whereExists($pessoaSegueVisitante))
                ->orWhere(fn (Builder $query) => $query
                    ->where('presencas.visibilidade', Visibilidade::Mutuos)
                    ->whereExists($pessoaSegueVisitante)
                    ->whereExists(fn (QueryBuilder $query) => $query
                        ->selectRaw('1')->from('seguidores')
                        ->where('seguidores.seguidor_id', $visitante->id)
                        ->whereColumn('seguidores.seguido_id', 'presencas.user_id'))));
    }

    /**
     * Amigos do visitante que vão: presenças "vou" que ele pode ver, de quem ele segue.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deAmigosQueVao(Builder $query, User $visitante): void
    {
        $query->visivelPara($visitante)
            ->where('presencas.status', StatusPresenca::Vou)
            ->whereExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')->from('seguidores')
                ->where('seguidores.seguidor_id', $visitante->id)
                ->whereColumn('seguidores.seguido_id', 'presencas.user_id'));
    }
}
