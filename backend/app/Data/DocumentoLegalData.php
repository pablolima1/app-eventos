<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TipoDocumentoLegal;
use App\Models\DocumentoLegal;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * Termos de uso ou política de privacidade em vigor. `html` só vem na leitura do documento (GET /legal/{tipo}).
 */
final class DocumentoLegalData extends Data
{
    public function __construct(
        public TipoDocumentoLegal $tipo,
        public string $titulo,
        public string $versao,
        public ?string $publicado_em,
        public ?string $html = null,
    ) {}

    public static function fromModel(DocumentoLegal $documento, bool $comConteudo = false): self
    {
        return new self(
            tipo: $documento->tipo,
            titulo: $documento->tipo->label(),
            versao: $documento->versao,
            publicado_em: $documento->publicado_em?->toDateString(),
            // O texto é Markdown escrito pela equipe; HTML cru é descartado por segurança.
            html: $comConteudo
                ? Str::markdown($documento->conteudo, ['html_input' => 'strip', 'allow_unsafe_links' => false])
                : null,
        );
    }
}
