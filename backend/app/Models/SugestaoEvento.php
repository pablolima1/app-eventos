<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\DigitsOnlyCast;
use App\Enums\PrecoTipo;
use App\Enums\RelacaoSugestao;
use App\Enums\StatusSugestao;
use Carbon\CarbonImmutable;
use Database\Factories\SugestaoEventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento enviado pelo formulário "Divulgue seu evento", à espera da aprovação da equipe.
 *
 * @property int $id
 * @property int $cidade_id
 * @property string $local_nome
 * @property string $titulo
 * @property string|null $descricao
 * @property CarbonImmutable $inicia_em
 * @property CarbonImmutable|null $termina_em
 * @property PrecoTipo $preco_tipo
 * @property int|null $preco_min
 * @property string|null $link
 * @property RelacaoSugestao $relacao
 * @property string $contato_nome
 * @property string $contato_telefone
 * @property int|null $enviada_por
 * @property StatusSugestao $status
 * @property int|null $evento_id
 * @property string|null $motivo_recusa
 * @property int|null $analisada_por
 * @property CarbonImmutable|null $analisada_em
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Cidade $cidade
 * @property-read Evento|null $evento
 * @property-read User|null $analista
 */
#[Fillable([
    'cidade_id', 'local_nome', 'titulo', 'descricao', 'inicia_em', 'termina_em', 'preco_tipo', 'preco_min', 'link',
    'relacao', 'contato_nome', 'contato_telefone', 'enviada_por', 'status', 'evento_id', 'motivo_recusa',
    'analisada_por', 'analisada_em',
])]
final class SugestaoEvento extends Model
{
    /** @use HasFactory<SugestaoEventoFactory> */
    use HasFactory;

    protected $table = 'sugestoes_evento';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pendente',
        'preco_tipo' => 'nao_informado',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicia_em' => 'datetime',
            'termina_em' => 'datetime',
            'preco_tipo' => PrecoTipo::class,
            'preco_min' => 'integer',
            'relacao' => RelacaoSugestao::class,
            'contato_telefone' => DigitsOnlyCast::class,
            'status' => StatusSugestao::class,
            'analisada_em' => 'datetime',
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
     * @return BelongsTo<Evento, $this>
     */
    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function analista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analisada_por');
    }
}
