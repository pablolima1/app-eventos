<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\ImagemCast;
use App\Enums\FonteEvento;
use App\Enums\PrecoTipo;
use App\Enums\StatusEvento;
use App\Enums\TipoEvento;
use App\Support\Imagem;
use Carbon\CarbonImmutable;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $cidade_id
 * @property int $local_id
 * @property TipoEvento $tipo
 * @property string $titulo
 * @property string $slug
 * @property string|null $descricao
 * @property CarbonImmutable $inicia_em
 * @property CarbonImmutable|null $termina_em
 * @property PrecoTipo $preco_tipo
 * @property int|null $preco_min Centavos
 * @property int|null $preco_max Centavos
 * @property string|null $link_ingresso
 * @property Imagem|null $capa
 * @property StatusEvento $status
 * @property CarbonImmutable|null $destaque_ate
 * @property FonteEvento $fonte
 * @property string|null $fonte_url
 * @property int|null $criado_por
 * @property int $total_vou
 * @property int $total_talvez
 * @property int $total_visualizacoes
 * @property int|null $termometro 0 a 100
 * @property CarbonImmutable|null $publicado_em
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Cidade $cidade
 * @property-read Local $local
 */
#[Fillable([
    'cidade_id', 'local_id', 'tipo', 'titulo', 'slug', 'descricao', 'inicia_em', 'termina_em', 'preco_tipo', 'preco_min',
    'preco_max', 'link_ingresso', 'capa', 'status', 'destaque_ate', 'fonte', 'fonte_url', 'criado_por',
    'publicado_em',
])]
final class Evento extends Model
{
    /** @use HasFactory<EventoFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'eventos';

    /**
     * Contadores e termômetro são mantidos por jobs, por isso ficam fora do Fillable.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'preco_tipo' => 'nao_informado',
        'status' => 'rascunho',
        'tipo' => 'especial',
        'fonte' => 'manual',
        'total_vou' => 0,
        'total_talvez' => 0,
        'total_visualizacoes' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capa' => ImagemCast::class,
            'inicia_em' => 'datetime',
            'termina_em' => 'datetime',
            'preco_tipo' => PrecoTipo::class,
            'preco_min' => 'integer',
            'preco_max' => 'integer',
            'status' => StatusEvento::class,
            'tipo' => TipoEvento::class,
            'destaque_ate' => 'datetime',
            'fonte' => FonteEvento::class,
            'total_vou' => 'integer',
            'total_talvez' => 'integer',
            'total_visualizacoes' => 'integer',
            'termometro' => 'integer',
            'publicado_em' => 'datetime',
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
     * @return BelongsTo<Local, $this>
     */
    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    /**
     * Atrações na ordem de apresentação.
     *
     * @return BelongsToMany<Atracao, $this>
     */
    public function atracoes(): BelongsToMany
    {
        return $this->belongsToMany(Atracao::class, 'evento_atracao')
            ->withPivot(['horario', 'ordem'])
            ->orderByPivot('ordem');
    }

    /**
     * @return BelongsToMany<Categoria, $this>
     */
    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'evento_categoria');
    }

    /**
     * @return HasMany<Presenca, $this>
     */
    public function presencas(): HasMany
    {
        return $this->hasMany(Presenca::class);
    }
}
