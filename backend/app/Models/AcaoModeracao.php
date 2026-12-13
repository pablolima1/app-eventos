<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TipoAcaoModeracao;
use Carbon\CarbonImmutable;
use Database\Factories\AcaoModeracaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trilha de auditoria da moderação: o registro não é editado depois de criado.
 *
 * @property int $id
 * @property int|null $moderador_id
 * @property int|null $user_id Usuário alvo
 * @property int|null $denuncia_id
 * @property TipoAcaoModeracao $acao
 * @property string $motivo
 * @property CarbonImmutable|null $created_at
 * @property-read User|null $moderador
 */
#[Fillable(['moderador_id', 'user_id', 'denuncia_id', 'acao', 'motivo'])]
final class AcaoModeracao extends Model
{
    /** @use HasFactory<AcaoModeracaoFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'acoes_moderacao';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acao' => TipoAcaoModeracao::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function moderador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderador_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Denuncia, $this>
     */
    public function denuncia(): BelongsTo
    {
        return $this->belongsTo(Denuncia::class);
    }
}
