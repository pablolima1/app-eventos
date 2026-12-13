<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TipoDocumentoLegal;
use Carbon\CarbonImmutable;
use Database\Factories\DocumentoLegalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Versão dos termos de uso ou da política de privacidade.
 *
 * @property int $id
 * @property TipoDocumentoLegal $tipo
 * @property string $versao
 * @property string $conteudo
 * @property CarbonImmutable|null $publicado_em
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tipo', 'versao', 'conteudo', 'publicado_em'])]
final class DocumentoLegal extends Model
{
    /** @use HasFactory<DocumentoLegalFactory> */
    use HasFactory;

    protected $table = 'documentos_legais';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoDocumentoLegal::class,
            'publicado_em' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Consentimento, $this>
     */
    public function consentimentos(): HasMany
    {
        return $this->hasMany(Consentimento::class);
    }
}
