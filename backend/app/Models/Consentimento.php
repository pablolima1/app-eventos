<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ConsentimentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prova do aceite de uma versão de documento legal (LGPD).
 *
 * @property int $id
 * @property int $user_id
 * @property int $documento_legal_id
 * @property CarbonImmutable $aceito_em
 * @property string|null $ip
 * @property-read User $user
 * @property-read DocumentoLegal $documentoLegal
 */
#[Fillable(['user_id', 'documento_legal_id', 'aceito_em', 'ip'])]
final class Consentimento extends Model
{
    /** @use HasFactory<ConsentimentoFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'consentimentos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aceito_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DocumentoLegal, $this>
     */
    public function documentoLegal(): BelongsTo
    {
        return $this->belongsTo(DocumentoLegal::class);
    }
}
